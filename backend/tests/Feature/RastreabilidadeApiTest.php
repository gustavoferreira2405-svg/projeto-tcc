<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RastreabilidadeApiTest extends TestCase
{
    use RefreshDatabase;

    private MateriaPrima $fruta;

    private MateriaPrima $embalagem;

    private Fornecedor $fazenda;

    private Fornecedor $distribuidora;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fruta = MateriaPrima::factory()->create(['nome' => 'Manga Tommy in natura']);
        $this->embalagem = MateriaPrima::factory()->create(['nome' => 'Embalagem plastica 1kg']);
        $this->fazenda = Fornecedor::factory()->create(['nome' => 'Fazenda Santa Rita']);
        $this->distribuidora = Fornecedor::factory()->create(['nome' => 'Distribuidora Insumos Norte']);
    }

    /**
     * O recebimento de um lote de origem, criado uma vez so.
     *
     * Antes cada linha de consumo repetia numero, procedencia e fornecedor;
     * agora a origem e uma entidade, e varios lotes de producao apontam para
     * o mesmo registro.
     */
    private function recebimento(
        MateriaPrima $materiaPrima,
        string $numeroLote,
        Fornecedor $fornecedor,
        string $procedencia,
    ): Recebimento {
        return Recebimento::firstOrCreate(
            ['materia_prima_id' => $materiaPrima->id, 'numero_lote' => $numeroLote],
            [
                'fornecedor_id' => $fornecedor->id,
                'procedencia' => $procedencia,
                'quantidade_recebida' => 100000,
                'custo_unitario' => 2.85,
                'data_recebimento' => now()->subMonth()->toDateString(),
                'user_id' => User::factory()->create()->id,
            ],
        );
    }

    /** Cria um lote com uma fruta principal e, opcionalmente, uma embalagem. */
    private function loteCom(string $codigo, string $loteFruta, ?string $loteEmbalagem = null): Lote
    {
        $lote = Lote::factory()->create([
            'codigo_lote' => $codigo,
            'produto_id' => Produto::factory()->create(['nome' => 'Polpa de Manga'])->id,
            'quantidade_produzida' => 300,
        ]);

        LoteMateriaPrima::factory()->create([
            'lote_id' => $lote->id,
            'recebimento_id' => $this->recebimento(
                $this->fruta,
                $loteFruta,
                $this->fazenda,
                'Fazenda Santa Rita - Barras/PI',
            )->id,
            'materia_prima_id' => $this->fruta->id,
            'principal' => true,
            'quantidade_utilizada' => 500,
        ]);

        if ($loteEmbalagem) {
            LoteMateriaPrima::factory()->secundaria()->create([
                'lote_id' => $lote->id,
                'recebimento_id' => $this->recebimento(
                    $this->embalagem,
                    $loteEmbalagem,
                    $this->distribuidora,
                    'Distribuidora Insumos Norte - Teresina/PI',
                )->id,
                'materia_prima_id' => $this->embalagem->id,
                'quantidade_utilizada' => 300,
            ]);
        }

        return $lote;
    }

    // ================================================== Acesso

    public function test_rastreabilidade_exige_autenticacao(): void
    {
        $this->getJson('/api/rastreabilidade/lote/QUALQUER')->assertUnauthorized();
        $this->getJson('/api/rastreabilidade/busca')->assertUnauthorized();
    }

    /** Consulta e liberada a qualquer perfil: recall nao espera aprovacao. */
    public function test_operador_pode_consultar_rastreabilidade(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001');

        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-20260301-001')
            ->assertOk();
    }

    // ================================================== Montante

    public function test_montante_reconstitui_a_origem_do_lote(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001', 'EMB-202603');

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-20260301-001');

        $resposta->assertOk()
            ->assertJsonPath('data.lote.codigo_lote', 'PMA-20260301-001')
            ->assertJsonPath('data.lote.produto.nome', 'Polpa de Manga')
            ->assertJsonCount(2, 'data.origens')
            ->assertJsonPath('data.origens.0.materia_prima.nome', 'Manga Tommy in natura')
            ->assertJsonPath('data.origens.0.lote_mp', 'MA-2026-0001')
            ->assertJsonPath('data.origens.0.procedencia', 'Fazenda Santa Rita - Barras/PI')
            ->assertJsonPath('data.origens.0.fornecedor.nome', 'Fazenda Santa Rita')
            ->assertJsonPath('data.origens.0.principal', true)
            ->assertJsonPath('data.resumo.total_materias_primas', 2)
            ->assertJsonPath('data.resumo.fornecedores_envolvidos', 2);
    }

    /**
     * O gancho do recall: partindo de um produto com problema, o gestor ve na
     * hora quantos outros lotes compartilham a mesma origem.
     */
    public function test_montante_conta_outros_lotes_com_a_mesma_origem(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001', 'EMB-202603');
        // Outros dois lotes usam a mesma embalagem, mas frutas diferentes
        $this->loteCom('PMA-20260302-001', 'MA-2026-0002', 'EMB-202603');
        $this->loteCom('PMA-20260303-001', 'MA-2026-0003', 'EMB-202603');

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-20260301-001');

        $resposta->assertOk()
            // A fruta deste lote e exclusiva dele
            ->assertJsonPath('data.origens.0.outros_lotes_afetados', 0)
            // A embalagem e compartilhada com outros dois
            ->assertJsonPath('data.origens.1.outros_lotes_afetados', 2)
            ->assertJsonPath('data.resumo.outros_lotes_alcancados', 2);
    }

    public function test_montante_ignora_lotes_excluidos_na_contagem(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001', 'EMB-202603');
        $descartado = $this->loteCom('PMA-20260302-001', 'MA-2026-0002', 'EMB-202603');
        $descartado->delete();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-20260301-001')
            ->assertOk()
            ->assertJsonPath('data.origens.1.outros_lotes_afetados', 0)
            ->assertJsonPath('data.resumo.outros_lotes_alcancados', 0);
    }

    public function test_montante_devolve_404_para_codigo_inexistente(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/lote/NAO-EXISTE-001')
            ->assertNotFound();
    }

    // ================================================== Jusante

    public function test_jusante_lista_todos_os_lotes_que_usaram_a_origem(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001', 'EMB-202603');
        $this->loteCom('PMA-20260302-001', 'MA-2026-0002', 'EMB-202603');
        $this->loteCom('PMA-20260303-001', 'MA-2026-0003', 'OUTRA-EMB');

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?materia_prima_id={$this->embalagem->id}&lote_mp=EMB-202603");

        $resposta->assertOk()
            ->assertJsonPath('data.materia_prima.nome', 'Embalagem plastica 1kg')
            ->assertJsonPath('data.lote_mp', 'EMB-202603')
            ->assertJsonPath('data.resumo.lotes_afetados', 2)
            // 300 + 300 produzidos nos dois lotes atingidos
            ->assertJsonPath('data.resumo.volume_total_produzido', '600.0000')
            ->assertJsonPath('data.resumo.quantidade_total_consumida', '600.0000')
            // O que daquela entrega ainda esta na fabrica — num recall, e o que da para reter
            ->assertJsonPath('data.resumo.saldo_em_estoque', '99400.0000')
            ->assertJsonCount(2, 'data.lotes')
            ->assertJsonPath('data.fornecedores.0.nome', 'Distribuidora Insumos Norte');
    }

    public function test_jusante_ignora_lotes_excluidos(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001', 'EMB-202603');
        $this->loteCom('PMA-20260302-001', 'MA-2026-0002', 'EMB-202603')->delete();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?materia_prima_id={$this->embalagem->id}&lote_mp=EMB-202603")
            ->assertOk()
            ->assertJsonPath('data.resumo.lotes_afetados', 1);
    }

    /**
     * Numeros de lote reais frequentemente tem barra ("123/2026"). Por isso o
     * lote de origem vai por query string, e nao no caminho da URL.
     */
    public function test_jusante_aceita_lote_de_origem_com_barra(): void
    {
        $this->loteCom('PMA-20260301-001', '0345/2026');

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?materia_prima_id={$this->fruta->id}&lote_mp=".urlencode('0345/2026'))
            ->assertOk()
            ->assertJsonPath('data.lote_mp', '0345/2026')
            ->assertJsonPath('data.resumo.lotes_afetados', 1);
    }

    /** Entrega recebida mas ainda nao usada: a consulta responde, com zero lotes. */
    public function test_jusante_de_entrega_ainda_nao_consumida_devolve_lista_vazia(): void
    {
        $this->recebimento($this->fruta, 'MA-2026-9999', $this->fazenda, 'Fazenda Santa Rita');

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?materia_prima_id={$this->fruta->id}&lote_mp=MA-2026-9999")
            ->assertOk()
            ->assertJsonPath('data.resumo.lotes_afetados', 0)
            // Nada foi consumido, entao a entrega inteira ainda esta em estoque
            ->assertJsonPath('data.resumo.saldo_em_estoque', '100000.0000')
            ->assertJsonCount(0, 'data.lotes');
    }

    /** Lote de origem que nunca foi recebido nao existe para o sistema. */
    public function test_jusante_de_origem_inexistente_devolve_404(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?materia_prima_id={$this->fruta->id}&lote_mp=NUNCA-RECEBIDO")
            ->assertNotFound();
    }

    public function test_jusante_exige_a_identificacao_da_origem(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/jusante')
            ->assertStatus(422)
            ->assertJsonValidationErrors('lote_mp');
    }

    /** Atalho: quando a origem ja e conhecida pelo id do recebimento. */
    public function test_jusante_aceita_o_id_do_recebimento(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001');
        $recebimento = Recebimento::where('numero_lote', 'MA-2026-0001')->firstOrFail();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?recebimento_id={$recebimento->id}")
            ->assertOk()
            ->assertJsonPath('data.lote_mp', 'MA-2026-0001')
            ->assertJsonPath('data.resumo.lotes_afetados', 1);
    }

    // ================================================== Busca livre

    public function test_busca_encontra_por_lote_de_origem_e_por_procedencia(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001', 'EMB-202603');
        $gestor = User::factory()->gestor()->create();

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/rastreabilidade/busca?lote_mp=MA-2026')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lote.codigo_lote', 'PMA-20260301-001')
            ->assertJsonPath('data.0.materia_prima.nome', 'Manga Tommy in natura');

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/rastreabilidade/busca?procedencia=Barras')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_busca_filtra_por_fornecedor_e_por_periodo(): void
    {
        $antigo = $this->loteCom('PMA-20260110-001', 'MA-2026-0001');
        $antigo->update(['data_fabricacao' => '2026-01-10']);
        $recente = $this->loteCom('PMA-20260710-001', 'MA-2026-0002');
        $recente->update(['data_fabricacao' => '2026-07-10']);

        $gestor = User::factory()->gestor()->create();

        $this->actingAs($gestor, 'sanctum')
            ->getJson("/api/rastreabilidade/busca?fornecedor_id={$this->fazenda->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/rastreabilidade/busca?data_inicio=2026-06-01')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.lote.codigo_lote', 'PMA-20260710-001');
    }

    public function test_busca_ignora_linhas_de_lotes_excluidos(): void
    {
        $this->loteCom('PMA-20260301-001', 'MA-2026-0001')->delete();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/rastreabilidade/busca?lote_mp=MA-2026')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // ================================================== Somente leitura

    /**
     * O modulo nao tem verbo de escrita: a rastreabilidade e consequencia do
     * registro do lote, nunca um lancamento proprio.
     */
    public function test_rastreabilidade_nao_aceita_escrita(): void
    {
        $gestor = User::factory()->gestor()->create();

        $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/rastreabilidade/busca', [])
            ->assertStatus(405);

        $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/rastreabilidade/lote/PMA-20260301-001', [])
            ->assertStatus(405);
    }
}
