<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoteApiTest extends TestCase
{
    use RefreshDatabase;

    private Produto $produto;

    private Recebimento $recebimentoDaFruta;

    private Recebimento $recebimentoDaEmbalagem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->produto = Produto::factory()->create([
            'nome' => 'Polpa de Manga',
            'unidade_medida' => 'kg',
        ]);

        $fornecedor = Fornecedor::factory()->create();
        $registrante = User::factory()->create();

        $this->recebimentoDaFruta = Recebimento::factory()->create([
            'materia_prima_id' => MateriaPrima::factory()->create([
                'nome' => 'Manga Tommy in natura',
                'unidade_medida' => 'kg',
            ])->id,
            'numero_lote' => 'MA-2026-9001',
            'fornecedor_id' => $fornecedor->id,
            'procedencia' => 'Sitio Boa Esperanca - Barras/PI',
            'quantidade_recebida' => 1000,
            'custo_unitario' => 2.85,
            'user_id' => $registrante->id,
        ]);

        $this->recebimentoDaEmbalagem = Recebimento::factory()->create([
            'materia_prima_id' => MateriaPrima::factory()->create([
                'nome' => 'Embalagem plastica 1kg',
                'unidade_medida' => 'un',
            ])->id,
            'numero_lote' => 'EMB-202608',
            'fornecedor_id' => $fornecedor->id,
            'procedencia' => 'Distribuidora Insumos Norte',
            'quantidade_recebida' => 5000,
            'custo_unitario' => 0.45,
            'user_id' => $registrante->id,
        ]);
    }

    /** @param array<string, mixed> $sobrescrever */
    private function payload(array $sobrescrever = []): array
    {
        return array_replace([
            'produto_id' => $this->produto->id,
            'quantidade_produzida' => 372.5,
            'data_fabricacao' => now()->toDateString(),
            'data_validade' => now()->addYear()->toDateString(),
            'observacoes' => null,
            // O operador escolhe o RECEBIMENTO e informa quanto usou. Origem,
            // fornecedor e preco vem de la — nada disso e redigitado.
            'materias_primas' => [
                [
                    'recebimento_id' => $this->recebimentoDaFruta->id,
                    'principal' => true,
                    'quantidade_utilizada' => 600,
                ],
                [
                    'recebimento_id' => $this->recebimentoDaEmbalagem->id,
                    'principal' => false,
                    'quantidade_utilizada' => 373,
                ],
            ],
            'custos' => [
                ['tipo' => 'mao_de_obra', 'descricao' => 'Equipe de processamento', 'valor' => 130.00],
                ['tipo' => 'indireto', 'descricao' => 'Energia e camara fria', 'valor' => 45.50],
            ],
        ], $sobrescrever);
    }

    // ================================================== A entrada unica

    /**
     * O operador e quem esta no chao de fabrica no momento da producao.
     * Barra-lo empurraria o registro para depois, de memoria — o problema
     * que o sistema existe para resolver.
     */
    public function test_operador_pode_registrar_lote(): void
    {
        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload())
            ->assertCreated();

        $this->assertDatabaseCount('lotes', 1);
    }

    public function test_codigo_do_lote_e_gerado_pelo_servidor_e_nao_aceito_do_cliente(): void
    {
        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload(['codigo_lote' => 'CODIGO-FALSIFICADO']));

        $resposta->assertCreated()
            ->assertJsonPath('data.codigo_lote', 'PMA-'.now()->format('Ymd').'-001');
    }

    public function test_sequencial_do_codigo_avanca_no_mesmo_dia(): void
    {
        $gestor = User::factory()->gestor()->create();

        $primeiro = $this->actingAs($gestor, 'sanctum')->postJson('/api/lotes', $this->payload());
        $segundo = $this->actingAs($gestor, 'sanctum')->postJson('/api/lotes', $this->payload([
            'materias_primas' => [[
                'recebimento_id' => $this->recebimentoDaFruta->id,
                'principal' => true,
                'quantidade_utilizada' => 300,
            ]],
        ]));

        $this->assertSame('PMA-'.now()->format('Ymd').'-001', $primeiro->json('data.codigo_lote'));
        $this->assertSame('PMA-'.now()->format('Ymd').'-002', $segundo->json('data.codigo_lote'));
    }

    public function test_unidade_de_medida_e_herdada_do_produto(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            // Cliente tenta impor outra unidade
            ->postJson('/api/lotes', $this->payload(['unidade_medida' => 't']))
            ->assertCreated()
            ->assertJsonPath('data.unidade_medida', 'kg');
    }

    public function test_registrante_vem_do_token_e_nao_do_payload(): void
    {
        $operador = User::factory()->operador()->create();
        $outro = User::factory()->gestor()->create();

        $this->actingAs($operador, 'sanctum')
            ->postJson('/api/lotes', $this->payload(['user_id' => $outro->id]))
            ->assertCreated()
            ->assertJsonPath('data.registrado_por.id', $operador->id);
    }

    /**
     * O preco vem do recebimento, nao do payload. Se pudesse ser digitado no
     * lote, dois lotes da mesma entrega poderiam registrar precos diferentes.
     */
    public function test_custo_unitario_vem_do_recebimento_e_ignora_o_que_o_cliente_enviar(): void
    {
        $payload = $this->payload();
        $payload['materias_primas'][0]['custo_unitario'] = 999.99;
        $payload['materias_primas'][0]['custo_total'] = 999999;

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload)
            ->assertCreated()
            // 600 x 2,85 — o preco do recebimento
            ->assertJsonPath('data.materias_primas.0.custo_unitario', '2.8500')
            ->assertJsonPath('data.materias_primas.0.custo_total', '1710.00');
    }

    /** A origem exibida no lote vem do recebimento, gravada uma vez so. */
    public function test_origem_do_consumo_vem_do_recebimento(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.materias_primas.0.lote_mp', 'MA-2026-9001')
            ->assertJsonPath('data.materias_primas.0.procedencia', 'Sitio Boa Esperanca - Barras/PI')
            ->assertJsonPath('data.materias_primas.0.recebimento_id', $this->recebimentoDaFruta->id);
    }

    // ================================================== Saldo de estoque

    /**
     * A regra que torna o estoque real: o saldo nao e um numero mantido em
     * paralelo que pode divergir da producao — ele restringe a producao.
     */
    public function test_nao_se_pode_consumir_mais_do_que_ha_em_saldo(): void
    {
        $payload = $this->payload();
        // O recebimento tem 1000 kg; o lote tenta usar 1200
        $payload['materias_primas'][0]['quantidade_utilizada'] = 1200;

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload);

        $resposta->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas.0.quantidade_utilizada');

        // A mensagem diz o saldo disponivel, para o operador saber quanto pode usar
        $mensagem = $resposta->json('errors')['materias_primas.0.quantidade_utilizada'][0];
        $this->assertStringContainsString('em saldo', $mensagem);
        $this->assertStringContainsString('MA-2026-9001', $mensagem);

        $this->assertDatabaseCount('lotes', 0);
    }

    public function test_saldo_considera_o_que_outros_lotes_ja_consumiram(): void
    {
        $gestor = User::factory()->gestor()->create();

        // Primeiro lote consome 600 dos 1000 disponiveis
        $this->actingAs($gestor, 'sanctum')->postJson('/api/lotes', $this->payload())->assertCreated();

        // Restam 400; um segundo lote pedindo 500 deve ser barrado
        $segundo = $this->payload();
        $segundo['materias_primas'][0]['quantidade_utilizada'] = 500;

        $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/lotes', $segundo)
            ->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas.0.quantidade_utilizada');
    }

    /**
     * Na edicao, o consumo do proprio lote sera substituido — considera-lo
     * faria o lote competir com a sua propria versao anterior.
     */
    public function test_edicao_nao_faz_o_lote_competir_com_a_propria_versao(): void
    {
        $gestor = User::factory()->gestor()->create();

        $id = $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/lotes', $this->payload())->json('data.id');

        // Reenviar os mesmos 600 kg tem de passar: eles voltam ao saldo antes
        // de serem consumidos de novo.
        $this->actingAs($gestor, 'sanctum')
            ->putJson("/api/lotes/{$id}", $this->payload())
            ->assertOk();
    }

    /**
     * Recebimento reconstituido do historico nao tem total conhecido. Sem
     * saldo contra o que comparar, barrar o lancamento seria pior do que
     * aceita-lo.
     */
    public function test_recebimento_sem_quantidade_conhecida_nao_bloqueia_o_lote(): void
    {
        $this->recebimentoDaFruta->update(['quantidade_recebida' => null]);

        $payload = $this->payload();
        $payload['materias_primas'][0]['quantidade_utilizada'] = 999999;

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload)
            ->assertCreated();
    }

    // ================================================== Derivacao

    public function test_custos_e_indicadores_sao_derivados_do_lote(): void
    {
        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload());

        $resposta->assertCreated()
            // MP: 600 x 2,85 = 1710,00 · 373 x 0,45 = 167,85
            ->assertJsonPath('data.custos_calculados.custo_materia_prima', '1877.85')
            ->assertJsonPath('data.custos_calculados.custo_outros', '175.50')
            ->assertJsonPath('data.custos_calculados.custo_total', '2053.35')
            // 2053,35 / 372,5
            ->assertJsonPath('data.custos_calculados.custo_unitario', '5.5123')
            // 372,5 / 600 — base e a MP PRINCIPAL, nao os 973 de consumo total
            ->assertJsonPath('data.indicadores.rendimento_pct', '62.08')
            ->assertJsonPath('data.indicadores.desperdicio_pct', '37.92')
            ->assertJsonPath('data.indicadores.consumo_materia_prima', '973.0000');
    }

    /**
     * Decimais derivados saem como string, igual aos vindos do banco. Sem isso
     * a mesma resposta traria "1710.00" e 1710 para grandezas do mesmo tipo.
     */
    public function test_decimais_derivados_sao_serializados_como_string(): void
    {
        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload([
                'custos' => [['tipo' => 'mao_de_obra', 'descricao' => 'Equipe', 'valor' => 100]],
            ]));

        $custos = $resposta->json('data.custos_calculados');

        $this->assertIsString($custos['custo_total']);
        $this->assertIsString($custos['custo_por_tipo']['outro']);
        $this->assertSame('100.00', $custos['custo_por_tipo']['mao_de_obra']);
        $this->assertSame('0.00', $custos['custo_por_tipo']['indireto']);
    }

    public function test_rendimento_e_desperdicio_sempre_somam_cem(): void
    {
        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload(['quantidade_produzida' => 386.61]));

        $rendimento = (float) $resposta->json('data.indicadores.rendimento_pct');
        $desperdicio = (float) $resposta->json('data.indicadores.desperdicio_pct');

        $this->assertSame(100.0, round($rendimento + $desperdicio, 2));
    }

    /** Nenhum indicador e gravado: as tabelas so guardam o que foi registrado. */
    public function test_nenhum_indicador_e_persistido(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload())
            ->assertCreated();

        $colunas = \Schema::getColumnListing('lotes');

        foreach (['rendimento', 'desperdicio', 'custo_total', 'custo_unitario'] as $derivado) {
            $this->assertNotContains($derivado, $colunas);
        }
    }

    // ================================================== Materia-prima principal

    public function test_materia_prima_unica_vira_principal_automaticamente(): void
    {
        $payload = $this->payload();
        $payload['materias_primas'] = [array_replace($payload['materias_primas'][0], ['principal' => false])];

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload)
            ->assertCreated()
            ->assertJsonPath('data.materias_primas.0.principal', true);
    }

    public function test_lote_com_varias_materias_primas_exige_uma_principal(): void
    {
        $payload = $this->payload();
        $payload['materias_primas'][0]['principal'] = false;

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload)
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.materias_primas.0',
                fn (string $m) => str_contains($m, 'qual matéria-prima é a principal'),
            );

        $this->assertDatabaseCount('lotes', 0);
    }

    public function test_duas_materias_primas_principais_sao_rejeitadas(): void
    {
        $payload = $this->payload();
        $payload['materias_primas'][1]['principal'] = true;

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload)
            ->assertStatus(422)
            ->assertJsonPath('errors.materias_primas.0', 'Apenas uma matéria-prima pode ser a principal.');
    }

    /** O mesmo recebimento duas vezes dobraria o consumo daquela entrega. */
    public function test_o_mesmo_recebimento_nao_pode_repetir_no_lote(): void
    {
        $payload = $this->payload();
        $payload['materias_primas'][1] = array_replace(
            $payload['materias_primas'][0],
            ['principal' => false],
        );

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas.1.recebimento_id');
    }

    // ================================================== Validacoes

    public function test_lote_sem_materia_prima_e_rejeitado(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload(['materias_primas' => []]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas');
    }

    public function test_data_de_fabricacao_no_futuro_e_rejeitada(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload([
                'data_fabricacao' => now()->addDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonPath('errors.data_fabricacao.0', 'A data de fabricação não pode estar no futuro.');
    }

    public function test_validade_anterior_a_fabricacao_e_rejeitada(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload([
                'data_fabricacao' => now()->toDateString(),
                'data_validade' => now()->subDay()->toDateString(),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_validade');
    }

    public function test_quantidade_produzida_deve_ser_maior_que_zero(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload(['quantidade_produzida' => 0]))
            ->assertStatus(422)
            ->assertJsonPath('errors.quantidade_produzida.0', 'A quantidade produzida deve ser maior que zero.');
    }

    public function test_produto_inativo_nao_recebe_lote_novo(): void
    {
        $this->produto->update(['ativo' => false]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('errors.produto_id.0', 'Este produto está inativo e não pode receber novos lotes.');
    }

    public function test_materia_prima_inativa_nao_entra_em_lote_novo(): void
    {
        $this->recebimentoDaFruta->materiaPrima->update(['ativo' => false]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas.0.recebimento_id');
    }

    public function test_tipo_de_custo_materia_prima_nao_existe(): void
    {
        // Aceitar este tipo permitiria contar a materia-prima duas vezes:
        // ela ja entra por lote_materias_primas.custo_total.
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload([
                'custos' => [['tipo' => 'materia_prima', 'descricao' => 'Manga', 'valor' => 1710]],
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('custos.0.tipo');
    }

    /** Um payload invalido nao pode deixar lote parcial no banco. */
    public function test_payload_invalido_nao_grava_nada(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->postJson('/api/lotes', $this->payload(['quantidade_produzida' => -5]))
            ->assertStatus(422);

        $this->assertDatabaseCount('lotes', 0);
        $this->assertDatabaseCount('lote_materias_primas', 0);
        $this->assertDatabaseCount('lote_custos', 0);
    }

    // ================================================== Consulta

    public function test_listagem_filtra_por_periodo_produto_e_codigo(): void
    {
        $gestor = User::factory()->gestor()->create();
        $outroProduto = Produto::factory()->create(['nome' => 'Polpa de Caju']);

        Lote::factory()->create([
            'produto_id' => $this->produto->id,
            'data_fabricacao' => '2026-03-10',
            'codigo_lote' => 'PMA-20260310-001',
            'user_id' => $gestor->id,
        ]);
        Lote::factory()->create([
            'produto_id' => $outroProduto->id,
            'data_fabricacao' => '2026-07-20',
            'codigo_lote' => 'PCA-20260720-001',
            'user_id' => $gestor->id,
        ]);

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/lotes?data_inicio=2026-07-01&data_fim=2026-07-31')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo_lote', 'PCA-20260720-001');

        $this->actingAs($gestor, 'sanctum')
            ->getJson("/api/lotes?produto_id={$this->produto->id}")
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo_lote', 'PMA-20260310-001');

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/lotes?codigo_lote=20260310')
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_previa_do_codigo_nao_grava_lote(): void
    {
        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->getJson("/api/lotes/proximo-codigo?produto_id={$this->produto->id}&data_fabricacao=".now()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.codigo_lote', 'PMA-'.now()->format('Ymd').'-001')
            ->assertJsonPath('data.previa', true);

        $this->assertDatabaseCount('lotes', 0);
    }

    // ================================================== Edicao e exclusao

    public function test_operador_nao_pode_editar_lote(): void
    {
        $lote = Lote::factory()->create(['produto_id' => $this->produto->id]);

        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->putJson("/api/lotes/{$lote->id}", $this->payload())
            ->assertForbidden();
    }

    public function test_edicao_substitui_materias_primas_e_custos(): void
    {
        $gestor = User::factory()->gestor()->create();

        $id = $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/lotes', $this->payload())->json('data.id');

        $novo = $this->payload();
        $novo['materias_primas'] = [$novo['materias_primas'][0]];
        $novo['custos'] = [];

        $resposta = $this->actingAs($gestor, 'sanctum')->putJson("/api/lotes/{$id}", $novo);

        $resposta->assertOk()
            ->assertJsonCount(1, 'data.materias_primas')
            ->assertJsonCount(0, 'data.custos')
            ->assertJsonPath('data.custos_calculados.custo_total', '1710.00');

        // Nao pode sobrar consumo fantasma da versao anterior
        $this->assertDatabaseCount('lote_materias_primas', 1);
        $this->assertDatabaseCount('lote_custos', 0);
    }

    public function test_codigo_do_lote_e_imutavel(): void
    {
        $gestor = User::factory()->gestor()->create();
        $criado = $this->actingAs($gestor, 'sanctum')->postJson('/api/lotes', $this->payload());
        $codigoOriginal = $criado->json('data.codigo_lote');

        $this->actingAs($gestor, 'sanctum')
            ->putJson("/api/lotes/{$criado->json('data.id')}", $this->payload(['codigo_lote' => 'OUTRO-CODIGO']))
            ->assertOk()
            ->assertJsonPath('data.codigo_lote', $codigoOriginal);
    }

    public function test_apenas_administrador_exclui_lote(): void
    {
        $lote = Lote::factory()->create(['produto_id' => $this->produto->id]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->deleteJson("/api/lotes/{$lote->id}")
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->deleteJson("/api/lotes/{$lote->id}")
            ->assertNoContent();
    }

    /** Soft delete: sai das consultas, permanece no banco. */
    public function test_lote_excluido_some_da_listagem_mas_continua_no_banco(): void
    {
        $lote = Lote::factory()->create(['produto_id' => $this->produto->id]);

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->deleteJson("/api/lotes/{$lote->id}")
            ->assertNoContent();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/lotes')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertNotNull(Lote::withTrashed()->find($lote->id));
    }

    public function test_registro_do_lote_e_auditado(): void
    {
        $operador = User::factory()->operador()->create();

        $id = $this->actingAs($operador, 'sanctum')
            ->postJson('/api/lotes', $this->payload())->json('data.id');

        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $operador->id,
            'acao' => 'criou',
            'entidade' => 'Lote',
            'entidade_id' => $id,
        ]);
    }
}
