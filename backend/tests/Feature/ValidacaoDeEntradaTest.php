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

/**
 * Entrada hostil.
 *
 * Nao testa o caminho feliz — isso os outros arquivos ja fazem. Testa o que
 * acontece quando alguem manda de proposito o que o formulario nao deveria
 * permitir: numeros que estouram a coluna, datas com o ano digitado errado,
 * texto sem fim, formula de planilha dentro de um nome de produto.
 *
 * Todo caso aqui foi encontrado atacando a API rodando, e cada um quebrava
 * alguma coisa antes da correcao.
 */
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
            'data_fabricacao' => now()->toDateString(),
            'materias_primas' => [[
                'recebimento_id' => $this->recebimento->id,
                'principal' => true,
                'quantidade_utilizada' => 200,
            ]],
        ], $sobrescrever);
    }

    private function gestor(): User
    {
        return User::factory()->gestor()->create();
    }

    // ==================================================== Estouro numerico

    /**
     * O caso que devolvia 500 com a query inteira na resposta.
     *
     * custo_total e numeric(14,2), e e DERIVADO de quantidade x preco. Validar
     * cada fator contra o limite da coluna nao basta: 10^10 x 10^10 passa nas
     * duas validacoes e so estoura no INSERT.
     */
    public function test_quantidade_que_estouraria_a_coluna_de_custo_e_recusada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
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
        $this->actingAs($this->gestor(), 'sanctum')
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

    /**
     * O produto dos dois tetos precisa caber em numeric(14,2), senao a
     * validacao passa e o banco recusa.
     */
    public function test_os_tetos_garantem_que_o_produto_cabe_na_coluna(): void
    {
        $this->assertLessThan(
            999999999999.99,
            Limites::QUANTIDADE_MAXIMA * Limites::VALOR_MAXIMO,
            'O produto dos tetos estoura numeric(14,2) — o erro 500 volta.',
        );
    }

    /**
     * 0,00001 passa em gt:0 mas numeric(14,4) o arredonda para zero: o lote
     * fica registrando producao nenhuma, e o custo unitario vira indefinido.
     */
    public function test_quantidade_abaixo_da_precisao_da_coluna_e_recusada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['quantidade_produzida' => 0.00001]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade_produzida');
    }

    public function test_quantidade_negativa_e_recusada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['quantidade_produzida' => -50]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade_produzida');
    }

    // ============================================================== Datas

    /**
     * Um ano digitado errado (2026 -> 1026) criava o lote sem reclamar, com
     * codigo PMA-10260101-001, e depois aparecia na serie temporal do painel.
     */
    public function test_data_de_fabricacao_muito_antiga_e_recusada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['data_fabricacao' => '1500-01-01']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fabricacao');
    }

    public function test_data_de_fabricacao_no_futuro_e_recusada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'data_fabricacao' => now()->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fabricacao');
    }

    public function test_validade_distante_demais_e_recusada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote(['data_validade' => '9999-12-31']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_validade');
    }

    /** O limite e uma faixa, nao uma parede: o que esta dentro passa. */
    public function test_data_dentro_da_faixa_e_aceita(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'data_fabricacao' => now()->subYears(2)->toDateString(),
                'data_validade' => now()->addYears(2)->toDateString(),
            ]))
            ->assertCreated();
    }

    // ============================================================= Textos

    public function test_texto_longo_demais_e_recusado(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/lotes', $this->lote([
                'observacoes' => str_repeat('a', Limites::TEXTO_LONGO_MAXIMO + 1),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('observacoes');
    }

    public function test_nome_de_produto_longo_demais_e_recusado(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/produtos', [
                'nome' => str_repeat('A', Limites::NOME_MAXIMO + 1),
                'unidade_medida' => 'kg',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nome');
    }

    /**
     * Termo gigante nao pode virar um ILIKE de dezenas de milhares de
     * caracteres. E truncado, e a consulta responde normalmente.
     */
    public function test_busca_com_termo_gigante_nao_derruba_a_listagem(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->getJson('/api/produtos?busca='.str_repeat('x', 20000))
            ->assertOk();
    }

    // ================================================== Injecao de formula

    /**
     * Excel e LibreOffice executam como formula toda celula que comeca com
     * = + - @. Um produto com esse nome passa por todas as validacoes (e so
     * texto) e vira formula ativa na planilha de quem abrir o relatorio.
     */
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

    /** A protecao nao pode estragar dado legitimo: numero negativo passa. */
    public function test_numero_negativo_nao_e_confundido_com_formula(): void
    {
        $formatar = new ReflectionMethod(PlanilhaCsv::class, 'formatarCelula');
        $formatar->setAccessible(true);

        $this->assertSame('-5,5', $formatar->invoke(null, -5.5));
        $this->assertSame('-12,30', $formatar->invoke(null, '-12.30'));
    }

    // ===================================================== Erro de servidor

    /**
     * Se ainda assim uma QueryException escapar, a resposta nao pode trazer a
     * query, o host nem o nome do banco — era exatamente o que acontecia.
     */
    /**
     * Rota protegida sem token responde 401, com ou sem o cabecalho Accept.
     *
     * O Laravel, por padrao, redireciona visitante nao autenticado para a rota
     * "login". Ela nao existe aqui, porque a tela de login vive no front-end:
     * a tentativa de gerar a URL estourava e o cliente recebia 500 com a pilha
     * de chamadas. Aparecia ao digitar /api/indicadores direto no navegador.
     */
    public function test_sem_token_responde_401_mesmo_sem_cabecalho_accept(): void
    {
        $this->getJson('/api/indicadores')->assertStatus(401);

        // Sem Accept: e o que o navegador envia quando alguem digita a URL.
        $resposta = $this->call('GET', '/api/indicadores');

        $this->assertSame(401, $resposta->getStatusCode());
        $this->assertStringNotContainsString('Route [login] not defined', $resposta->getContent());
    }

    public function test_erro_de_banco_nao_vaza_sql_na_resposta(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')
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
