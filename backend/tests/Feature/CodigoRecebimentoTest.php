<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\PreenchimentoDeCodigosDeRecebimento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CodigoRecebimentoTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private User $gerente;

    private MateriaPrima $manga;

    private int $lotesDoFornecedor = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create();
        $this->gerente = User::factory()->gerente()->for($this->empresa)->create();
        $this->manga = MateriaPrima::factory()->for($this->empresa)->create(['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg']);
    }

    /** @param  array<string, mixed>  $extras */
    private function dados(array $extras = []): array
    {
        return array_replace([
            'materia_prima_id' => $this->manga->id,
            'numero_lote' => sprintf('MA-202609-%03d', ++$this->lotesDoFornecedor),
            'procedencia' => 'Fazenda Santa Rita',
            'quantidade_recebida' => 500,
            'custo_unitario' => 3.1,
            'data_recebimento' => '2026-09-12',
        ], $extras);
    }

    /** @param  array<string, mixed>  $extras */
    private function registrar(array $extras = [], ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->gerente, 'sanctum')
            ->postJson('/api/recebimentos', $this->dados($extras));
    }

    /** @param  array<string, mixed>  $atributos */
    private function recebimentoDaFabrica(array $atributos = []): Recebimento
    {
        return Recebimento::factory()->for($this->empresa)->create([
            'materia_prima_id' => $this->manga->id,
            'fornecedor_id' => Fornecedor::factory()->for($this->empresa)->create()->id,
            'user_id' => $this->gerente->id,
            'quantidade_recebida' => 500,
            'custo_unitario' => 3.1,
            ...$atributos,
        ]);
    }

    private function zerarCodigos(): void
    {
        DB::statement('alter table recebimentos alter column codigo drop not null');
        DB::table('recebimentos')->update(['codigo' => null]);
        DB::table('sequencias_de_codigo')->delete();
    }

    public function test_cadastro_manual_gera_o_codigo_com_a_data_e_a_sequencia_do_dia(): void
    {
        $this->registrar()->assertCreated()->assertJsonPath('data.codigo', 'ENT-20260912-001');
        $this->registrar()->assertCreated()->assertJsonPath('data.codigo', 'ENT-20260912-002');
        $this->registrar(['data_recebimento' => '2026-09-13'])->assertCreated()->assertJsonPath('data.codigo', 'ENT-20260913-001');
    }

    public function test_importacao_da_nfe_gera_um_codigo_para_cada_recebimento(): void
    {
        $fornecedor = Fornecedor::factory()->for($this->empresa)->create();
        $item = fn (string $lote) => [
            'materia_prima_id' => $this->manga->id,
            'numero_lote' => $lote,
            'procedencia' => 'Cooperativa do Vale',
            'quantidade_recebida' => 300,
            'custo_unitario' => 2.9,
        ];

        $this->registrar()->assertCreated();

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/recebimentos/nfe', [
                'fornecedor_id' => $fornecedor->id,
                'documento_fiscal' => 'NF-e 4871',
                'data_recebimento' => '2026-09-12',
                'itens' => [$item('MA-202609-901'), $item('MA-202609-902')],
            ])
            ->assertCreated();

        $this->assertSame(
            ['ENT-20260912-001', 'ENT-20260912-002', 'ENT-20260912-003'],
            Recebimento::orderBy('id')->pluck('codigo')->all(),
        );
    }

    public function test_cada_empresa_tem_a_propria_sequencia(): void
    {
        $outraEmpresa = Empresa::factory()->create();
        $gerenteDaOutra = User::factory()->gerente()->for($outraEmpresa)->create();
        $mangaDaOutra = MateriaPrima::factory()->for($outraEmpresa)->create(['nome' => 'Manga', 'unidade_medida' => 'kg']);

        $this->registrar()->assertJsonPath('data.codigo', 'ENT-20260912-001');
        $this->registrar(['materia_prima_id' => $mangaDaOutra->id], $gerenteDaOutra)->assertJsonPath('data.codigo', 'ENT-20260912-001');
        $this->registrar()->assertJsonPath('data.codigo', 'ENT-20260912-002');
    }

    public function test_codigo_de_recebimento_excluido_nao_e_reaproveitado(): void
    {
        $this->registrar()->assertJsonPath('data.codigo', 'ENT-20260912-001');
        $segundo = $this->registrar()->assertJsonPath('data.codigo', 'ENT-20260912-002')->json('data.id');

        $this->actingAs($this->gerente, 'sanctum')->deleteJson("/api/recebimentos/{$segundo}")->assertNoContent();

        $this->registrar()->assertJsonPath('data.codigo', 'ENT-20260912-003');
    }

    public function test_correcao_pelo_funcionario_e_pelo_gerente_mantem_o_codigo(): void
    {
        $funcionario = User::factory()->funcionario()->for($this->empresa)->create();
        $hoje = now(config('acesso.fuso'))->toDateString();
        $resposta = $this->registrar(['data_recebimento' => $hoje], $funcionario)->assertCreated();
        $id = $resposta->json('data.id');
        $codigo = $resposta->json('data.codigo');

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$id}", $this->dados([
                'numero_lote' => 'MA-202609-777',
                'data_recebimento' => now(config('acesso.fuso'))->subDay()->toDateString(),
                'codigo' => 'ENT-19990101-999',
            ]))
            ->assertOk()
            ->assertJsonPath('data.codigo', $codigo);

        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/recebimentos/{$id}", $this->dados(['procedencia' => 'Sítio Boa Esperança', 'codigo' => 'X']))
            ->assertOk()
            ->assertJsonPath('data.codigo', $codigo);

        $this->assertSame($codigo, Recebimento::findOrFail($id)->codigo);
    }

    public function test_o_codigo_nao_pode_ser_trocado_direto_no_registro(): void
    {
        $recebimento = $this->recebimentoDaFabrica();
        $recebimento->setAttribute('codigo', 'ENT-20260101-001');

        $this->expectException(\LogicException::class);

        $recebimento->save();
    }

    public function test_sem_data_de_recebimento_usa_o_dia_do_cadastro_no_horario_de_sao_paulo(): void
    {
        $this->travelTo(Carbon::parse('2026-09-13 01:30:00', 'UTC'));

        $this->registrar(['data_recebimento' => null])
            ->assertCreated()
            ->assertJsonPath('data.codigo', 'ENT-20260912-001')
            ->assertJsonPath('data.data_recebimento', null);
    }

    public function test_limite_de_999_recebimentos_no_mesmo_dia(): void
    {
        DB::table('sequencias_de_codigo')->insert([
            'empresa_id' => $this->empresa->id,
            'prefixo' => 'ENT',
            'data' => '2026-09-12',
            'ultimo' => 999,
        ]);

        $this->registrar()
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_recebimento');

        $this->assertSame(0, Recebimento::count());
    }

    public function test_preenche_os_recebimentos_que_ja_existiam_por_dia_e_por_ordem_de_cadastro(): void
    {
        $primeiro = $this->recebimentoDaFabrica(['data_recebimento' => '2026-09-12']);
        $terceiro = $this->recebimentoDaFabrica(['data_recebimento' => '2026-09-13']);
        $segundo = $this->recebimentoDaFabrica(['data_recebimento' => '2026-09-12']);
        $semData = $this->recebimentoDaFabrica(['data_recebimento' => '2026-09-13']);

        $this->zerarCodigos();
        DB::table('recebimentos')->where('id', $semData->id)->update([
            'data_recebimento' => null,
            'created_at' => '2026-09-14 02:00:00',
        ]);

        $this->assertSame(4, PreenchimentoDeCodigosDeRecebimento::executar('America/Sao_Paulo'));

        $this->assertSame('ENT-20260912-001', $primeiro->fresh()->codigo);
        $this->assertSame('ENT-20260912-002', $segundo->fresh()->codigo);
        $this->assertSame('ENT-20260913-001', $terceiro->fresh()->codigo);
        $this->assertSame('ENT-20260913-002', $semData->fresh()->codigo);

        $this->assertSame(
            ['2026-09-12' => 2, '2026-09-13' => 2],
            DB::table('sequencias_de_codigo')->orderBy('data')->pluck('ultimo', 'data')
                ->mapWithKeys(fn ($ultimo, $data) => [substr((string) $data, 0, 10) => (int) $ultimo])->all(),
        );

        $this->registrar(['data_recebimento' => '2026-09-13'])->assertJsonPath('data.codigo', 'ENT-20260913-003');
    }

    public function test_preenchimento_continua_depois_do_ultimo_numero_do_dia(): void
    {
        $antigo = $this->recebimentoDaFabrica(['data_recebimento' => '2026-09-12']);
        $this->zerarCodigos();
        DB::table('sequencias_de_codigo')->insert([
            'empresa_id' => $this->empresa->id,
            'prefixo' => 'ENT',
            'data' => '2026-09-12',
            'ultimo' => 5,
        ]);

        PreenchimentoDeCodigosDeRecebimento::executar('America/Sao_Paulo');

        $this->assertSame('ENT-20260912-006', $antigo->fresh()->codigo);
        $this->assertSame(0, PreenchimentoDeCodigosDeRecebimento::executar('America/Sao_Paulo'));
    }

    public function test_busca_encontra_o_codigo_digitado_em_minusculas(): void
    {
        $this->registrar()->assertJsonPath('data.codigo', 'ENT-20260912-001');
        $this->registrar(['data_recebimento' => '2026-09-13']);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/recebimentos?busca=ent-20260912-001')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo', 'ENT-20260912-001');

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/recebimentos/opcoes?busca=ent-20260913')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.codigo', 'ENT-20260913-001');
    }

    public function test_codigo_aparece_na_ficha_do_lote_na_rastreabilidade_e_no_estoque(): void
    {
        $recebimento = $this->recebimentoDaFabrica(['data_recebimento' => '2026-09-12']);
        $produto = Produto::factory()->for($this->empresa)->create(['nome' => 'Polpa de Manga']);
        $lote = Lote::factory()->for($this->empresa)->create(['produto_id' => $produto->id]);
        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create(['lote_id' => $lote->id, 'quantidade_utilizada' => 10]);
        $codigo = $recebimento->codigo;

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson("/api/lotes/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.materias_primas.0.recebimento_codigo', $codigo);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson("/api/rastreabilidade/lote/{$lote->codigo_lote}")
            ->assertOk()
            ->assertJsonPath('data.origens.0.recebimento_codigo', $codigo);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?recebimento_id={$recebimento->id}")
            ->assertOk()
            ->assertJsonPath('data.recebimento_codigo', $codigo);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/estoque/lotes')
            ->assertOk()
            ->assertJsonPath('data.0.codigo', $codigo);
    }

    public function test_sigla_do_produto_nunca_e_a_dos_recebimentos(): void
    {
        $this->assertSame('ENX', Produto::factory()->make(['nome' => 'Entrecosto'])->sigla());
        $this->assertSame('ENX', Produto::factory()->make(['nome' => 'Ent'])->sigla());
        $this->assertSame('PAC', Produto::factory()->make(['nome' => 'Polpa de Acerola'])->sigla());
        $this->assertSame('EXT', Produto::factory()->make(['nome' => 'Extrato'])->sigla());
    }
}
