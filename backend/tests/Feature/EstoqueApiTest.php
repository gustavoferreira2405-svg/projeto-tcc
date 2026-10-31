<?php

namespace Tests\Feature;

use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EstoqueApiTest extends TestCase
{
    use RefreshDatabase;

    private MateriaPrima $fruta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fruta = MateriaPrima::factory()->create([
            'nome' => 'Manga Tommy in natura',
            'unidade_medida' => 'kg',
            'estoque_minimo' => 200,
        ]);
    }

    /** @param array<string, mixed> $atributos */
    private function recebimento(array $atributos = []): Recebimento
    {
        return Recebimento::factory()->create(array_replace([
            'materia_prima_id' => $this->fruta->id,
            'fornecedor_id' => Fornecedor::factory()->create()->id,
            'quantidade_recebida' => 1000,
            'user_id' => User::factory()->create()->id,
        ], $atributos));
    }

    private function consumir(Recebimento $recebimento, float $quantidade): void
    {
        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create([
            'lote_id' => Lote::factory()->create()->id,
            'quantidade_utilizada' => $quantidade,
        ]);
    }

    public function test_operador_pode_registrar_recebimento(): void
    {
        $this->actingAs(User::factory()->funcionario()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Fazenda Santa Rita - Barras/PI',
                'quantidade_recebida' => 1000,
                'custo_unitario' => 2.85,
                'data_recebimento' => Limites::hoje()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.numero_lote', 'MA-2026-0001')
            ->assertJsonPath('data.saldo', '1000.0000');
    }

    public function test_registrante_vem_do_token(): void
    {
        $operador = User::factory()->funcionario()->create();

        $this->actingAs($operador, 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Origem',
                'custo_unitario' => 2.85,
                'user_id' => User::factory()->create()->id,
            ])
            ->assertCreated();

        $this->assertSame($operador->id, Recebimento::first()->user_id);
    }

    public function test_mesmo_lote_da_mesma_materia_prima_nao_repete(): void
    {
        $this->recebimento(['numero_lote' => 'MA-2026-0001']);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Origem',
                'custo_unitario' => 3.00,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.numero_lote.0', 'Já existe um recebimento desta matéria-prima com este número de lote.');
    }

    public function test_o_mesmo_numero_pode_existir_em_outra_materia_prima(): void
    {
        $this->recebimento(['numero_lote' => 'L-001']);
        $outra = MateriaPrima::factory()->create();

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $outra->id,
                'numero_lote' => 'L-001',
                'procedencia' => 'Origem',
                'custo_unitario' => 1.00,
            ])
            ->assertCreated();
    }

    public function test_nao_se_pode_reduzir_o_recebido_abaixo_do_ja_consumido(): void
    {
        $recebimento = $this->recebimento(['numero_lote' => 'MA-2026-0001']);
        $this->consumir($recebimento, 700);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->putJson("/api/recebimentos/{$recebimento->id}", [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Origem',
                'quantidade_recebida' => 500,
                'custo_unitario' => 2.85,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantidade_recebida');
    }

    public function test_recebimento_ja_consumido_nao_pode_ser_excluido(): void
    {
        $recebimento = $this->recebimento();
        $this->consumir($recebimento, 100);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->deleteJson("/api/recebimentos/{$recebimento->id}")
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.recebimento.0',
                fn (string $m) => str_contains($m, 'não pode ser excluído'),
            );
    }

    public function test_recebimento_sem_uso_pode_ser_excluido(): void
    {
        $recebimento = $this->recebimento();

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->deleteJson("/api/recebimentos/{$recebimento->id}")
            ->assertNoContent();
    }

    public function test_validade_anterior_ao_recebimento_e_rejeitada(): void
    {
        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Origem',
                'custo_unitario' => 2.85,
                'data_recebimento' => Limites::hoje()->toDateString(),
                'data_validade' => Limites::hoje()->subDay()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_validade');
    }

    public function test_saldo_e_recebido_menos_consumido(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        $this->consumir($recebimento, 300);
        $this->consumir($recebimento, 250);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque')
            ->assertOk()
            ->assertJsonPath('data.0.nome', 'Manga Tommy in natura')
            ->assertJsonPath('data.0.total_recebido', '1000.0000')
            ->assertJsonPath('data.0.total_consumido', '550.0000')
            ->assertJsonPath('data.0.saldo', '450.0000');
    }

    public function test_saldo_soma_varias_entregas_da_mesma_materia_prima(): void
    {
        $primeira = $this->recebimento(['numero_lote' => 'L-001', 'quantidade_recebida' => 600]);
        $segunda = $this->recebimento(['numero_lote' => 'L-002', 'quantidade_recebida' => 400]);
        $this->consumir($primeira, 600);
        $this->consumir($segunda, 100);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque')
            ->assertOk()
            ->assertJsonPath('data.0.saldo', '300.0000');
    }

    public function test_sinaliza_saldo_incompleto_quando_falta_a_quantidade_recebida(): void
    {
        $this->recebimento(['numero_lote' => 'L-001', 'quantidade_recebida' => null]);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque')
            ->assertOk()
            ->assertJsonPath('data.0.saldo_incompleto', true)
            ->assertJsonPath('data.0.recebimentos_sem_quantidade', 1);
    }

    public function test_saldo_por_lote_mostra_de_qual_entrega_ha_sobra(): void
    {
        $vazia = $this->recebimento(['numero_lote' => 'L-001', 'quantidade_recebida' => 500]);
        $this->recebimento(['numero_lote' => 'L-002', 'quantidade_recebida' => 400]);
        $this->consumir($vazia, 500);

        $comSaldo = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/lotes?com_saldo=1');

        $comSaldo->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.numero_lote', 'L-002')
            ->assertJsonPath('data.0.saldo', '400.0000');
    }

    public function test_lote_excluido_devolve_a_materia_prima_ao_saldo(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        $lote = Lote::factory()->create();
        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create([
            'lote_id' => $lote->id,
            'quantidade_utilizada' => 400,
        ]);

        $gestor = User::factory()->gerente()->create();

        $this->actingAs($gestor, 'sanctum')->getJson('/api/estoque')
            ->assertJsonPath('data.0.saldo', '600.0000');

        $lote->delete();

        $this->actingAs($gestor, 'sanctum')->getJson('/api/estoque')
            ->assertJsonPath('data.0.saldo', '1000.0000')
            ->assertJsonPath('data.0.total_consumido', '0.0000');
    }

    public function test_alerta_de_estoque_minimo(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);

        $this->consumir($recebimento, 900);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(1, 'data.abaixo_do_minimo')
            ->assertJsonPath('data.abaixo_do_minimo.0.nome', 'Manga Tommy in natura')
            ->assertJsonPath('data.abaixo_do_minimo.0.saldo', '100.0000');
    }

    public function test_materia_prima_sem_minimo_nao_gera_alerta(): void
    {
        $this->fruta->update(['estoque_minimo' => null]);
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        $this->consumir($recebimento, 999);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(0, 'data.abaixo_do_minimo');
    }

    public function test_alerta_de_validade_proxima(): void
    {
        $this->recebimento([
            'numero_lote' => 'L-VENCE',
            'quantidade_recebida' => 500,
            'data_validade' => Limites::hoje()->addDays(10)->toDateString(),
        ]);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(1, 'data.vencendo')
            ->assertJsonPath('data.vencendo.0.numero_lote', 'L-VENCE');
    }

    public function test_prazo_do_alerta_de_validade_e_ajustavel(): void
    {
        $this->recebimento([
            'numero_lote' => 'L-45-DIAS',
            'quantidade_recebida' => 500,
            'data_validade' => Limites::hoje()->addDays(45)->toDateString(),
        ]);

        $gestor = User::factory()->gerente()->create();

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(0, 'data.vencendo')
            ->assertJsonPath('data.dias_para_alerta_de_validade', 30);

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/estoque/alertas?dias=60')
            ->assertOk()
            ->assertJsonCount(1, 'data.vencendo')
            ->assertJsonPath('data.vencendo.0.numero_lote', 'L-45-DIAS')
            ->assertJsonPath('data.dias_para_alerta_de_validade', 60);
    }

    public function test_prazo_de_alerta_invalido_e_recusado(): void
    {
        $gestor = User::factory()->gerente()->create();

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/estoque/alertas?dias=0')
            ->assertStatus(422)
            ->assertJsonValidationErrors('dias');

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/estoque/alertas?dias=9999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('dias');
    }

    public function test_lote_vencendo_sem_saldo_nao_gera_alerta(): void
    {
        $recebimento = $this->recebimento([
            'quantidade_recebida' => 500,
            'data_validade' => Limites::hoje()->addDays(10)->toDateString(),
        ]);
        $this->consumir($recebimento, 500);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(0, 'data.vencendo');
    }

    public function test_produto_acabado_vencendo_ou_vencido_com_saldo_gera_alerta(): void
    {
        $this->fruta->update(['estoque_minimo' => null]);

        Lote::factory()->create([
            'codigo_lote' => 'PMA-VENCE',
            'quantidade_produzida' => 100,
            'data_validade' => Limites::hoje()->addDays(5)->toDateString(),
        ]);
        Lote::factory()->create([
            'codigo_lote' => 'PMA-VENCIDO',
            'quantidade_produzida' => 40,
            'data_validade' => Limites::hoje()->subDays(3)->toDateString(),
        ]);
        Lote::factory()->create([
            'codigo_lote' => 'PMA-LONGE',
            'quantidade_produzida' => 80,
            'data_validade' => Limites::hoje()->addDays(200)->toDateString(),
        ]);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(2, 'data.produto_vencendo')
            ->assertJsonPath('data.produto_vencendo.0.codigo_lote', 'PMA-VENCIDO')
            ->assertJsonPath('data.produto_vencendo.0.dias_para_vencer', -3)
            ->assertJsonPath('data.produto_vencendo.0.saldo', '40.0000')
            ->assertJsonPath('data.produto_vencendo.1.codigo_lote', 'PMA-VENCE')
            ->assertJsonPath('data.total', 2);
    }

    public function test_produto_acabado_ja_expedido_nao_gera_alerta(): void
    {
        $lote = Lote::factory()->create([
            'quantidade_produzida' => 100,
            'data_validade' => Limites::hoje()->addDays(5)->toDateString(),
        ]);

        ExpedicaoItem::factory()->create([
            'expedicao_id' => Expedicao::factory()->create()->id,
            'lote_id' => $lote->id,
            'quantidade' => 100,
        ]);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(0, 'data.produto_vencendo');
    }

    public function test_estoque_exige_autenticacao(): void
    {
        $this->getJson('/api/estoque')->assertUnauthorized();
        $this->getJson('/api/estoque/alertas')->assertUnauthorized();
    }

    public function test_estoque_nao_aceita_lancamento_de_movimentacao(): void
    {
        $admin = User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/estoque', [])->assertStatus(405);
        $this->actingAs($admin, 'sanctum')->postJson('/api/estoque/alertas', [])->assertStatus(405);
    }
}
