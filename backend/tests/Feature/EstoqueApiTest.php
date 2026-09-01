<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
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

    // ============================================== Recebimento (CRUD)

    /** Quem esta na doca recebendo a carga precisa poder registrar na hora. */
    public function test_operador_pode_registrar_recebimento(): void
    {
        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Fazenda Santa Rita - Barras/PI',
                'quantidade_recebida' => 1000,
                'custo_unitario' => 2.85,
                'data_recebimento' => now()->toDateString(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.numero_lote', 'MA-2026-0001')
            ->assertJsonPath('data.saldo', '1000.0000');
    }

    public function test_registrante_vem_do_token(): void
    {
        $operador = User::factory()->operador()->create();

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

    /** O par (materia-prima, numero do lote) identifica a origem. */
    public function test_mesmo_lote_da_mesma_materia_prima_nao_repete(): void
    {
        $this->recebimento(['numero_lote' => 'MA-2026-0001']);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Origem',
                'custo_unitario' => 3.00,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.numero_lote.0', 'Já existe um recebimento desta matéria-prima com este número de lote.');
    }

    /** O mesmo numero em materias-primas diferentes e legitimo. */
    public function test_o_mesmo_numero_pode_existir_em_outra_materia_prima(): void
    {
        $this->recebimento(['numero_lote' => 'L-001']);
        $outra = MateriaPrima::factory()->create();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $outra->id,
                'numero_lote' => 'L-001',
                'procedencia' => 'Origem',
                'custo_unitario' => 1.00,
            ])
            ->assertCreated();
    }

    /**
     * Reduzir a quantidade abaixo do que ja saiu produziria saldo negativo,
     * que nao existe fisicamente.
     */
    public function test_nao_se_pode_reduzir_o_recebido_abaixo_do_ja_consumido(): void
    {
        $recebimento = $this->recebimento(['numero_lote' => 'MA-2026-0001']);
        $this->consumir($recebimento, 700);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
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

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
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

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->deleteJson("/api/recebimentos/{$recebimento->id}")
            ->assertNoContent();
    }

    public function test_validade_anterior_ao_recebimento_e_rejeitada(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $this->fruta->id,
                'numero_lote' => 'MA-2026-0001',
                'procedencia' => 'Origem',
                'custo_unitario' => 2.85,
                'data_recebimento' => now()->toDateString(),
                'data_validade' => now()->subDay()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_validade');
    }

    // ============================================== Saldo derivado

    /**
     * O saldo nao e coluna nem tabela: e recebido menos consumido, calculado
     * a cada consulta. Por isso nao tem como divergir da producao.
     */
    public function test_saldo_e_recebido_menos_consumido(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        $this->consumir($recebimento, 300);
        $this->consumir($recebimento, 250);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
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

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/estoque')
            ->assertOk()
            ->assertJsonPath('data.0.saldo', '300.0000');
    }

    /**
     * Entrega sem total conhecido (reconstituida do historico) torna o saldo
     * um piso, nao o numero exato. A interface precisa saber disso.
     */
    public function test_sinaliza_saldo_incompleto_quando_falta_a_quantidade_recebida(): void
    {
        $this->recebimento(['numero_lote' => 'L-001', 'quantidade_recebida' => null]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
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

        $comSaldo = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/estoque/lotes?com_saldo=1');

        $comSaldo->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.numero_lote', 'L-002')
            ->assertJsonPath('data.0.saldo', '400.0000');
    }

    /**
     * Lote excluido devolve a materia-prima ao saldo: ele nao consumiu nada de
     * fato. Sem isso o estoque divergiria do painel e dos custos, que ja
     * ignoram lotes excluidos.
     */
    public function test_lote_excluido_devolve_a_materia_prima_ao_saldo(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        $lote = Lote::factory()->create();
        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create([
            'lote_id' => $lote->id,
            'quantidade_utilizada' => 400,
        ]);

        $gestor = User::factory()->gestor()->create();

        $this->actingAs($gestor, 'sanctum')->getJson('/api/estoque')
            ->assertJsonPath('data.0.saldo', '600.0000');

        $lote->delete();

        $this->actingAs($gestor, 'sanctum')->getJson('/api/estoque')
            ->assertJsonPath('data.0.saldo', '1000.0000')
            ->assertJsonPath('data.0.total_consumido', '0.0000');
    }

    // ============================================== Alertas

    public function test_alerta_de_estoque_minimo(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        // Minimo e 200; consumir 900 deixa 100
        $this->consumir($recebimento, 900);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(1, 'data.abaixo_do_minimo')
            ->assertJsonPath('data.abaixo_do_minimo.0.nome', 'Manga Tommy in natura')
            ->assertJsonPath('data.abaixo_do_minimo.0.saldo', '100.0000');
    }

    /** Sem minimo cadastrado nao ha alerta — e nao um alerta com limite inventado. */
    public function test_materia_prima_sem_minimo_nao_gera_alerta(): void
    {
        $this->fruta->update(['estoque_minimo' => null]);
        $recebimento = $this->recebimento(['quantidade_recebida' => 1000]);
        $this->consumir($recebimento, 999);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(0, 'data.abaixo_do_minimo');
    }

    public function test_alerta_de_validade_proxima(): void
    {
        $this->recebimento([
            'numero_lote' => 'L-VENCE',
            'quantidade_recebida' => 500,
            'data_validade' => now()->addDays(10)->toDateString(),
        ]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(1, 'data.vencendo')
            ->assertJsonPath('data.vencendo.0.numero_lote', 'L-VENCE');
    }

    /** Avisar sobre lote sem sobra nao ajuda: nao ha o que reter nem descartar. */
    public function test_lote_vencendo_sem_saldo_nao_gera_alerta(): void
    {
        $recebimento = $this->recebimento([
            'quantidade_recebida' => 500,
            'data_validade' => now()->addDays(10)->toDateString(),
        ]);
        $this->consumir($recebimento, 500);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/estoque/alertas')
            ->assertOk()
            ->assertJsonCount(0, 'data.vencendo');
    }

    // ============================================== Acesso e escrita

    public function test_estoque_exige_autenticacao(): void
    {
        $this->getJson('/api/estoque')->assertUnauthorized();
        $this->getJson('/api/estoque/alertas')->assertUnauthorized();
    }

    /**
     * O estoque e derivado: nao existe lancamento de movimentacao. A entrada e
     * o recebimento, a saida e o consumo no lote.
     */
    public function test_estoque_nao_aceita_lancamento_de_movimentacao(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/estoque', [])->assertStatus(405);
        $this->actingAs($admin, 'sanctum')->postJson('/api/estoque/alertas', [])->assertStatus(405);
    }
}
