<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use App\Support\PlanilhaCsv;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionMethod;
use Tests\TestCase;

class ValidacaoDeEntradaTest extends TestCase
{
    use RefreshDatabase;

    private Produto $produto;

    private Recebimento $recebimento;

    protected function setUp(): void
    {
        parent::setUp();

        $this->produto = Produto::factory()->create(['unidade_medida' => 'kg']);

        $this->recebimento = Recebimento::factory()->create([
            'materia_prima_id' => MateriaPrima::factory()->create(['unidade_medida' => 'kg'])->id,
            'fornecedor_id' => Fornecedor::factory()->create()->id,
            'quantidade_recebida' => 100000,
            'custo_unitario' => 2.85,
        ]);
    }

    /** @param array<string, mixed> $sobrescrever */
    private function lote(array $sobrescrever = []): array
    {
        return array_replace([
            'produto_id' => $this->produto->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => Limites::hoje()->toDateString(),
            'materias_primas' => [[
                'recebimento_id' => $this->recebimento->id,
                'principal' => true,
                'quantidade_utilizada' => 200,
            ]],
        ], $sobrescrever);
    }

    private function gerente(): User
    {
        return User::factory()->gerente()->create();
    }

    public function test_quantidade_que_estouraria_a_coluna_de_custo_e_recusada(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'materias_primas' => [[
                    'recebimento_id' => $this->recebimento->id,
                    'principal' => true,
                    'quantidade_utilizada' => 9999999990,
                ]],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas.0.quantidade_utilizada');
    }

    public function test_preco_alem_do_teto_e_recusado_no_recebimento(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->recebimento->materia_prima_id,
                'numero_lote' => 'CARO-001',
                'procedencia' => 'origem',
                'quantidade_recebida' => 100,
                'custo_unitario' => 9999999999,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('custo_unitario');
    }

    public function test_os_tetos_garantem_que_o_produto_cabe_na_coluna(): void
    {
        $this->assertLessThan(
            999999999999.99,
            Limites::QUANTIDADE_MAXIMA * Limites::VALOR_MAXIMO,
            'O produto dos tetos estoura numeric(14,2) — o erro 500 volta.',
        );
    }

    public function test_quantidade_abaixo_da_precisao_da_coluna_e_recusada(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['quantidade_produzida' => 0.00001]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade_produzida');
    }

    public function test_quantidade_negativa_e_recusada(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['quantidade_produzida' => -50]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade_produzida');
    }

    public function test_data_de_fabricacao_muito_antiga_e_recusada(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['data_fabricacao' => '1500-01-01']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fabricacao');
    }

    public function test_data_de_fabricacao_no_futuro_e_recusada(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'data_fabricacao' => Limites::hoje()->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fabricacao');
    }

    public function test_validade_distante_demais_e_recusada(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['data_validade' => '9999-12-31']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_validade');
    }

    public function test_data_dentro_da_faixa_e_aceita(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'data_fabricacao' => Limites::hoje()->subYears(2)->toDateString(),
                'data_validade' => Limites::hoje()->addYears(2)->toDateString(),
            ]))
            ->assertCreated();
    }

    public function test_texto_longo_demais_e_recusado(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'observacoes' => str_repeat('a', Limites::TEXTO_LONGO_MAXIMO + 1),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('observacoes');
    }

    public function test_nome_de_produto_longo_demais_e_recusado(): void
    {
        $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->postJson('/api/produtos', [
                'nome' => str_repeat('A', Limites::NOME_MAXIMO + 1),
                'unidade_medida' => 'kg',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nome');
    }

    public function test_busca_com_termo_gigante_nao_derruba_a_listagem(): void
    {
        $this->actingAs($this->gerente(), 'sanctum')
            ->getJson('/api/produtos?busca='.str_repeat('x', 20000))
            ->assertOk();
    }

    public function test_formula_de_planilha_e_neutralizada_no_csv(): void
    {
        $formatar = new ReflectionMethod(PlanilhaCsv::class, 'formatarCelula');
        $formatar->setAccessible(true);

        $ataques = [
            '=HYPERLINK("http://ruim","x")',
            '+1+1',
            '@SUM(A1:A9)',
            '-cmd|/c calc',
        ];

        foreach ($ataques as $ataque) {
            $this->assertStringStartsWith(
                "'",
                $formatar->invoke(null, $ataque),
                "Formula nao neutralizada: {$ataque}",
            );
        }
    }

    public function test_numero_negativo_nao_e_confundido_com_formula(): void
    {
        $formatar = new ReflectionMethod(PlanilhaCsv::class, 'formatarCelula');
        $formatar->setAccessible(true);

        $this->assertSame('-5,5', $formatar->invoke(null, -5.5));
        $this->assertSame('-12,30', $formatar->invoke(null, '-12.30'));
    }

    public function test_sem_token_responde_401_mesmo_sem_cabecalho_accept(): void
    {
        $this->getJson('/api/indicadores')->assertStatus(401);

        $resposta = $this->call('GET', '/api/indicadores');

        $this->assertSame(401, $resposta->getStatusCode());
        $this->assertStringNotContainsString('Route [login] not defined', $resposta->getContent());
    }

    public function test_erro_de_banco_nao_vaza_sql_na_resposta(): void
    {
        $resposta = $this->actingAs($this->gerente(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'materias_primas' => [[
                    'recebimento_id' => $this->recebimento->id,
                    'principal' => true,
                    'quantidade_utilizada' => 9999999990,
                ]],
            ]));

        $corpo = $resposta->getContent();

        foreach (['insert into', 'SQLSTATE', 'pgsql', 'Connection:'] as $vazamento) {
            $this->assertStringNotContainsStringIgnoringCase($vazamento, $corpo);
        }
    }
}
