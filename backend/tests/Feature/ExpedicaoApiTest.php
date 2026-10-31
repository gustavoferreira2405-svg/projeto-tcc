<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpedicaoApiTest extends TestCase
{
    use RefreshDatabase;

    private Produto $produto;

    private Cliente $cliente;

    private User $gestor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->produto = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        $this->cliente = Cliente::factory()->create(['nome' => 'Sorveteria do Parque']);
        $this->gestor = User::factory()->gerente()->create();
    }

    private function lote(float $quantidade = 100, array $sobrescrever = []): Lote
    {
        return Lote::factory()->create([
            'produto_id' => $this->produto->id,
            'quantidade_produzida' => $quantidade,
            'data_fabricacao' => Limites::hoje()->subDays(10)->toDateString(),
            'data_validade' => Limites::hoje()->addYear()->toDateString(),
            ...$sobrescrever,
        ]);
    }

    private function expedido(Lote $lote, float $quantidade, ?Cliente $cliente = null): Expedicao
    {
        $expedicao = Expedicao::factory()->create([
            'cliente_id' => ($cliente ?? $this->cliente)->id,
            'data_expedicao' => Limites::hoje()->subDays(2)->toDateString(),
        ]);

        ExpedicaoItem::factory()->create([
            'expedicao_id' => $expedicao->id,
            'lote_id' => $lote->id,
            'quantidade' => $quantidade,
        ]);

        return $expedicao;
    }

    /** @param  array<int, array<string, mixed>>  $itens */
    private function payload(array $itens, array $sobrescrever = []): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'data_expedicao' => Limites::hoje()->toDateString(),
            'documento_fiscal' => 'NF 001234',
            'itens' => $itens,
            ...$sobrescrever,
        ];
    }

    public function test_registra_expedicao_com_varios_lotes_e_desconta_o_saldo(): void
    {
        $a = $this->lote(100);
        $b = $this->lote(50);

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload([
                ['lote_id' => $a->id, 'quantidade' => 30],
                ['lote_id' => $b->id, 'quantidade' => 50],
            ]))
            ->assertCreated()
            ->assertJsonCount(2, 'data.itens')
            ->assertJsonPath('data.cliente.nome', 'Sorveteria do Parque')
            ->assertJsonPath('data.documento_fiscal', 'NF 001234');

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson("/api/lotes/{$a->id}")
            ->assertJsonPath('data.quantidade_expedida', '30.0000')
            ->assertJsonPath('data.saldo_produto', '70.0000');
    }

    public function test_nao_expede_mais_do_que_o_saldo_do_lote(): void
    {
        $lote = $this->lote(100);
        $this->expedido($lote, 70);

        $resposta = $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload([['lote_id' => $lote->id, 'quantidade' => 40]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('itens.0.quantidade');

        $this->assertStringContainsString('tem 30 kg disponíveis', $resposta->json('errors')['itens.0.quantidade'][0]);
    }

    public function test_nao_expede_antes_da_data_de_fabricacao(): void
    {
        $lote = $this->lote(100);

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload(
                [['lote_id' => $lote->id, 'quantidade' => 10]],
                ['data_expedicao' => Limites::hoje()->subDays(20)->toDateString()],
            ))
            ->assertStatus(422)
            ->assertJsonValidationErrors('itens.0.lote_id');
    }

    public function test_nao_expede_lote_vencido(): void
    {
        $lote = $this->lote(100, [
            'data_fabricacao' => Limites::hoje()->subYear()->toDateString(),
            'data_validade' => Limites::hoje()->subDays(5)->toDateString(),
        ]);

        $resposta = $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload([['lote_id' => $lote->id, 'quantidade' => 10]]))
            ->assertStatus(422);

        $this->assertStringContainsString('venceu em', $resposta->json('errors')['itens.0.lote_id'][0]);
    }

    public function test_mesmo_lote_duas_vezes_na_mesma_expedicao_e_recusado(): void
    {
        $lote = $this->lote(100);

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload([
                ['lote_id' => $lote->id, 'quantidade' => 10],
                ['lote_id' => $lote->id, 'quantidade' => 5],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('itens.1.lote_id');
    }

    public function test_cliente_inativo_nao_recebe_nova_expedicao(): void
    {
        $inativo = Cliente::factory()->inativo()->create();
        $lote = $this->lote(100);

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload(
                [['lote_id' => $lote->id, 'quantidade' => 10]],
                ['cliente_id' => $inativo->id],
            ))
            ->assertStatus(422)
            ->assertJsonValidationErrors('cliente_id');
    }

    public function test_lote_de_outra_empresa_e_recusado(): void
    {
        $outra = Empresa::factory()->create();
        $loteAlheio = Lote::factory()->for($outra)->create(['quantidade_produzida' => 100]);

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload([['lote_id' => $loteAlheio->id, 'quantidade' => 10]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('itens.0.lote_id');
    }

    public function test_editar_nao_conta_a_propria_quantidade_como_ja_expedida(): void
    {
        $lote = $this->lote(100);
        $expedicao = $this->expedido($lote, 80);

        $this->actingAs($this->gestor, 'sanctum')
            ->putJson("/api/expedicoes/{$expedicao->id}", $this->payload(
                [['lote_id' => $lote->id, 'quantidade' => 100]],
                ['data_expedicao' => Limites::hoje()->subDays(2)->toDateString()],
            ))
            ->assertOk()
            ->assertJsonPath('data.itens.0.quantidade', '100.0000');
    }

    public function test_gerente_exclui_funcionario_nao_e_a_exclusao_devolve_o_saldo(): void
    {
        $lote = $this->lote(100);
        $expedicao = $this->expedido($lote, 60);

        $this->actingAs(User::factory()->funcionario()->create(), 'sanctum')
            ->deleteJson("/api/expedicoes/{$expedicao->id}")
            ->assertForbidden();

        $this->actingAs($this->gestor, 'sanctum')
            ->deleteJson("/api/expedicoes/{$expedicao->id}")
            ->assertNoContent();

        $this->assertSame(100.0, $lote->fresh()->saldoDeProduto());
        $this->assertSoftDeleted($expedicao);
    }

    public function test_funcionario_corrige_a_propria_saida_do_dia_mas_nao_a_de_outra_pessoa(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $lote = $this->lote(100);

        $id = $this->actingAs($funcionario, 'sanctum')
            ->postJson('/api/expedicoes', $this->payload([['lote_id' => $lote->id, 'quantidade' => 10]]))
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/expedicoes/{$id}", $this->payload([['lote_id' => $lote->id, 'quantidade' => 5]]))
            ->assertOk();

        $this->actingAs(User::factory()->funcionario()->create(), 'sanctum')
            ->putJson("/api/expedicoes/{$id}", $this->payload([['lote_id' => $lote->id, 'quantidade' => 4]]))
            ->assertForbidden()
            ->assertJsonPath('message', 'Este registro não pode mais ser alterado por você. Peça a correção ao gerente.');
    }

    public function test_lote_ja_expedido_nao_pode_ser_excluido(): void
    {
        $lote = $this->lote(100);
        $this->expedido($lote, 10);

        $resposta = $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->deleteJson("/api/lotes/{$lote->id}")
            ->assertStatus(422);

        $this->assertStringContainsString('já foi expedido', $resposta->json('errors.lote.0'));
        $this->assertNotSoftDeleted($lote);
    }

    public function test_producao_nao_pode_ficar_abaixo_do_que_ja_saiu(): void
    {
        $recebimento = Recebimento::factory()->create(['quantidade_recebida' => 1000]);
        $lote = $this->lote(100);
        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create([
            'lote_id' => $lote->id,
            'quantidade_utilizada' => 150,
        ]);
        $this->expedido($lote, 70);

        $this->actingAs($this->gestor, 'sanctum')
            ->putJson("/api/lotes/{$lote->id}", [
                'produto_id' => $this->produto->id,
                'quantidade_produzida' => 50,
                'data_fabricacao' => $lote->data_fabricacao->toDateString(),
                'data_validade' => $lote->data_validade->toDateString(),
                'materias_primas' => [[
                    'recebimento_id' => $recebimento->id,
                    'principal' => true,
                    'quantidade_utilizada' => 150,
                ]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade_produzida');
    }

    public function test_cliente_que_ja_recebeu_nao_pode_ser_excluido(): void
    {
        $this->expedido($this->lote(100), 10);

        $this->actingAs($this->gestor, 'sanctum')
            ->deleteJson("/api/clientes/{$this->cliente->id}")
            ->assertStatus(422)
            ->assertJsonValidationErrors('cliente');
    }

    public function test_estoque_de_produto_lista_lotes_com_saldo_do_que_vence_primeiro(): void
    {
        $venceDepois = $this->lote(100, ['codigo_lote' => 'PMA-A', 'data_validade' => Limites::hoje()->addDays(30)->toDateString()]);
        $venceAntes = $this->lote(100, ['codigo_lote' => 'PMA-B', 'data_validade' => Limites::hoje()->addDays(10)->toDateString()]);
        $esgotado = $this->lote(40, ['codigo_lote' => 'PMA-C', 'data_validade' => Limites::hoje()->addDays(5)->toDateString()]);
        $this->expedido($esgotado, 40);
        $this->expedido($venceDepois, 25);

        $resposta = $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/estoque/produtos')
            ->assertOk();

        $this->assertSame(['PMA-B', 'PMA-A'], collect($resposta->json('data'))->pluck('codigo_lote')->all());
        $this->assertSame('75.0000', $resposta->json('data.1.saldo'));
        $this->assertSame('175.0000', $resposta->json('resumo.0.saldo'));
    }

    public function test_estoque_de_produto_pagina_sem_cortar_lotes(): void
    {
        foreach (range(1, 230) as $numero) {
            $this->lote(10, ['codigo_lote' => sprintf('PMA-%03d', $numero), 'data_validade' => Limites::hoje()->addDays($numero)->toDateString()]);
        }

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/estoque/produtos')
            ->assertOk()
            ->assertJsonCount(25, 'data')
            ->assertJsonPath('meta.total', 230)
            ->assertJsonPath('meta.last_page', 10)
            ->assertJsonPath('data.0.codigo_lote', 'PMA-001');

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/estoque/produtos?page=10')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.4.codigo_lote', 'PMA-230');
    }

    public function test_crud_de_cliente_respeita_perfil_e_nome_unico(): void
    {
        $this->actingAs(User::factory()->funcionario()->create(), 'sanctum')
            ->postJson('/api/clientes', ['nome' => 'Mercadinho Novo'])
            ->assertForbidden();

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/clientes', ['nome' => 'Mercadinho Novo', 'uf' => 'pi', 'municipio' => 'Picos'])
            ->assertCreated()
            ->assertJsonPath('data.localidade', 'Picos/PI');

        $this->actingAs($this->gestor, 'sanctum')
            ->postJson('/api/clientes', ['nome' => 'Mercadinho Novo'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nome');
    }
}
