<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\User;
use App\Services\DocumentoPeriodoService;
use App\Support\FiltroDeLotes;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProdutosEmDestaqueTest extends TestCase
{
    use RefreshDatabase;

    private const ROTAS_COM_FILTRO = ['/api/indicadores', '/api/custos', '/api/relatorios/producao'];

    private User $gerente;

    private int $lotes = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create();
    }

    private function produto(string $nome, bool $destaque = false, string $unidade = 'kg'): Produto
    {
        return Produto::factory()->create(['nome' => $nome, 'unidade_medida' => $unidade, 'destaque' => $destaque]);
    }

    private function lote(Produto $produto, float $produzido = 100, float $principal = 200, string $data = '2026-06-15'): Lote
    {
        $lote = Lote::factory()->create([
            'codigo_lote' => sprintf('LT-%04d', ++$this->lotes),
            'produto_id' => $produto->id,
            'quantidade_produzida' => $produzido,
            'unidade_medida' => $produto->unidade_medida,
            'data_fabricacao' => $data,
        ]);

        LoteMateriaPrima::factory()->create([
            'lote_id' => $lote->id,
            'principal' => true,
            'quantidade_utilizada' => $principal,
            'custo_unitario' => 2.0,
            'custo_total' => round($principal * 2.0, 2),
        ]);

        return $lote;
    }

    private function expedir(Lote $lote, float $quantidade, string $data = '2026-06-20'): Expedicao
    {
        $expedicao = Expedicao::factory()->create(['data_expedicao' => $data]);
        ExpedicaoItem::factory()->create(['expedicao_id' => $expedicao->id, 'lote_id' => $lote->id, 'quantidade' => $quantidade]);

        return $expedicao;
    }

    /** @param  array<string, mixed>  $mudancas */
    private function editar(Produto $produto, array $mudancas, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->gerente, 'sanctum')->putJson("/api/produtos/{$produto->id}", [
            'nome' => $produto->nome,
            'unidade_medida' => $produto->unidade_medida,
            'ativo' => $produto->ativo,
            ...$mudancas,
        ]);
    }

    private function comparativo(string $consulta = ''): TestResponse
    {
        return $this->actingAs($this->gerente, 'sanctum')->getJson("/api/indicadores/comparativo?agrupar_por=produto{$consulta}")->assertOk();
    }

    /** @return list<string> */
    private function rotulos(TestResponse $resposta): array
    {
        return array_column($resposta->json('data'), 'rotulo');
    }

    public function test_o_gerente_marca_e_desmarca_o_destaque_na_edicao_do_produto(): void
    {
        $produto = $this->produto('Polpa de Manga');

        $this->editar($produto, ['destaque' => true])->assertOk()->assertJsonPath('data.destaque', true);
        $this->assertTrue($produto->fresh()->destaque);

        $this->editar($produto->fresh(), ['destaque' => false])->assertOk()->assertJsonPath('data.destaque', false);
        $this->assertFalse($produto->fresh()->destaque);
    }

    public function test_o_limite_de_10_destaques_por_empresa_responde_422_com_mensagem_clara(): void
    {
        foreach (range(1, 10) as $i) {
            $this->produto(sprintf('Polpa %02d', $i), destaque: true);
        }
        $outra = Empresa::factory()->create();
        Produto::factory()->emDestaque()->create(['empresa_id' => $outra->id, 'nome' => 'Polpa de outra empresa']);
        $novo = $this->produto('Polpa de Caju');

        $this->editar($novo, ['destaque' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['destaque' => 'Já há 10 produtos em destaque, o máximo que cabe no painel. Tire o destaque de um deles antes de marcar este.']);

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Cajá', 'unidade_medida' => 'kg', 'destaque' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('destaque');

        $this->assertFalse($novo->fresh()->destaque);
        $this->assertSame(10, Produto::query()->emDestaque()->count());
    }

    public function test_com_o_limite_cheio_um_destacado_continua_editavel_e_desmarcar_abre_lugar(): void
    {
        $destacados = collect(range(1, 10))->map(fn ($i) => $this->produto(sprintf('Polpa %02d', $i), destaque: true));
        $novo = $this->produto('Polpa de Caju');

        $this->editar($destacados[0], ['destaque' => true, 'descricao' => 'Linha principal'])->assertOk();
        $this->editar($destacados[1], ['destaque' => false])->assertOk();
        $this->editar($novo, ['destaque' => true])->assertOk()->assertJsonPath('data.destaque', true);
    }

    public function test_quem_nao_gerencia_cadastros_nao_muda_o_destaque(): void
    {
        $produto = $this->produto('Polpa de Manga');
        $funcionario = User::factory()->funcionario()->create();

        $this->editar($produto, ['destaque' => true], $funcionario)->assertForbidden();
        $this->assertFalse($produto->fresh()->destaque);
    }

    public function test_inativar_o_produto_tira_o_destaque(): void
    {
        $produto = $this->produto('Polpa de Manga', destaque: true);

        $this->editar($produto, ['ativo' => false, 'destaque' => true])->assertOk()->assertJsonPath('data.destaque', false);
        $this->assertFalse($produto->fresh()->destaque);

        $inativo = $this->produto('Polpa de Caju');
        $inativo->update(['ativo' => false]);
        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/produtos/{$inativo->id}", ['nome' => 'Polpa de Caju', 'unidade_medida' => 'kg', 'destaque' => true])
            ->assertOk()
            ->assertJsonPath('data.destaque', false);
    }

    public function test_a_mudanca_do_destaque_entra_na_auditoria_com_o_rotulo_em_portugues(): void
    {
        $produto = $this->produto('Polpa de Manga');

        $this->editar($produto, ['destaque' => true])->assertOk();

        $registro = collect($this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria?entidade=Produto&acao=atualizou')->assertOk()->json('data'))->first();
        $campos = collect($registro['alteracoes'])->keyBy('rotulo');

        $this->assertTrue($campos->has('Destacar no painel'));
    }

    public function test_a_listagem_traz_o_que_saiu_nos_ultimos_90_dias_e_os_lugares_em_uso(): void
    {
        $manga = $this->produto('Polpa de Manga', destaque: true);
        $caju = $this->produto('Polpa de Caju');
        $lote = $this->lote($manga, data: Limites::hoje()->subDays(120)->toDateString());
        $this->expedir($lote, 120, Limites::hoje()->subDays(5)->toDateString());
        $this->expedir($lote, 200, Limites::hoje()->subDays(90)->toDateString());
        $this->expedir($lote, 999, Limites::hoje()->subDays(91)->toDateString());
        $this->expedir($lote, 777, Limites::hoje()->subDays(3)->toDateString())->delete();
        $loteExcluido = $this->lote($manga, data: Limites::hoje()->subDays(30)->toDateString());
        $this->expedir($loteExcluido, 555, Limites::hoje()->subDays(2)->toDateString());
        $loteExcluido->delete();

        $resposta = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos')->assertOk();
        $porNome = collect($resposta->json('data'))->keyBy('nome');

        $this->assertSame(['quantidade' => '320.0000', 'expedicoes' => 2], $porNome['Polpa de Manga']['saiu_recente']);
        $this->assertSame(['quantidade' => '0.0000', 'expedicoes' => 0], $porNome['Polpa de Caju']['saiu_recente']);
        $this->assertTrue($porNome['Polpa de Manga']['destaque']);
        $this->assertFalse($porNome[$caju->nome]['destaque']);
        $this->assertSame(['em_uso' => 1, 'limite' => 10], $resposta->json('meta.destaques'));
        $this->assertSame(90, $resposta->json('meta.dias_do_que_saiu'));
    }

    public function test_o_que_saiu_vem_numa_consulta_so_para_a_pagina_inteira(): void
    {
        $consultas = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos')->assertOk();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };

        foreach (range(1, 2) as $i) {
            $this->expedir($this->lote($this->produto("Polpa A{$i}")), 10, Limites::hoje()->toDateString());
        }
        $poucos = $consultas();

        foreach (range(1, 12) as $i) {
            $this->expedir($this->lote($this->produto("Polpa B{$i}")), 10, Limites::hoje()->toDateString());
        }

        $this->assertSame($poucos, $consultas());
    }

    public function test_com_3_destacados_entram_os_3_e_os_7_que_mais_sairam(): void
    {
        foreach (range(1, 3) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Destaque %02d', $i), destaque: true)), 1);
        }
        foreach (range(1, 12) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i))), $i * 10);
        }

        $resposta = $this->comparativo();
        $rotulos = $this->rotulos($resposta);

        $this->assertCount(10, $rotulos);
        $this->assertEqualsCanonicalizing(
            ['Destaque 01', 'Destaque 02', 'Destaque 03', 'Polpa 06', 'Polpa 07', 'Polpa 08', 'Polpa 09', 'Polpa 10', 'Polpa 11', 'Polpa 12'],
            $rotulos,
        );
        $this->assertSame(3, $resposta->json('destacados'));
        $this->assertSame(15, $resposta->json('total_itens'));
        $this->assertSame('Outros 5 produtos', $resposta->json('outros.rotulo'));
        $this->assertSame(
            ['Destaque 01', 'Destaque 02', 'Destaque 03'],
            collect($resposta->json('data'))->where('destaque', true)->pluck('rotulo')->sort()->values()->all(),
        );
    }

    public function test_com_10_destacados_o_grafico_mostra_so_os_10(): void
    {
        foreach (range(1, 10) as $i) {
            $this->lote($this->produto(sprintf('Destaque %02d', $i), destaque: true));
        }
        $this->expedir($this->lote($this->produto('Campeã de vendas')), 5000);

        $resposta = $this->comparativo();

        $this->assertNotContains('Campeã de vendas', $this->rotulos($resposta));
        $this->assertSame(10, $resposta->json('destacados'));
        $this->assertSame('Outro produto', $resposta->json('outros.rotulo'));
    }

    public function test_destacado_sem_lote_no_periodo_aparece_vazio_e_conta_no_total(): void
    {
        $parado = $this->produto('Polpa Parada', destaque: true);
        $this->lote($parado, data: '2026-01-10');
        $this->produto('Polpa Sem Lote e Sem Destaque');
        foreach (range(1, 11) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i))), $i);
        }

        $resposta = $this->comparativo('&data_inicio=2026-06-01&data_fim=2026-06-30');
        $parada = collect($resposta->json('data'))->firstWhere('rotulo', 'Polpa Parada');

        $this->assertNotNull($parada);
        $this->assertTrue($parada['sem_lote_no_periodo']);
        $this->assertTrue($parada['destaque']);
        $this->assertSame(0, $parada['quantidade_lotes']);
        $this->assertNull($parada['custo_materia_prima']);
        $this->assertSame('Polpa Parada', $resposta->json('data.9.rotulo'));
        $this->assertSame(12, $resposta->json('total_itens'));
        $this->assertSame(2, $resposta->json('outros.quantidade'));
    }

    public function test_produto_inativado_perde_o_destaque_mas_entra_pelos_mais_expedidos(): void
    {
        $manga = $this->produto('Polpa de Manga', destaque: true);
        $this->expedir($this->lote($manga), 900);
        foreach (range(1, 11) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i))), $i);
        }

        $this->editar($manga, ['ativo' => false])->assertOk();
        $item = collect($this->comparativo()->json('data'))->firstWhere('rotulo', 'Polpa de Manga');

        $this->assertNotNull($item);
        $this->assertFalse($item['destaque']);
    }

    public function test_o_filtro_em_destaque_mostra_so_os_lotes_dos_destacados_em_todas_as_rotas(): void
    {
        $manga = $this->produto('Polpa de Manga', destaque: true);
        $caju = $this->produto('Polpa de Caju');
        $this->expedir($this->lote($manga, 100, 200), 50);
        $this->lote($caju, 300, 400);

        $indicadores = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/indicadores?em_destaque=1')->assertOk();
        $this->assertSame(1, $indicadores->json('data.quantidade_lotes'));
        $this->assertSame('100.0000', $indicadores->json('data.volume_produzido'));
        $this->assertSame(['em_uso' => 1, 'limite' => 10], $indicadores->json('destaques'));
        $this->assertTrue($indicadores->json('filtros.em_destaque'));

        $this->assertSame(['Polpa de Manga'], $this->rotulos($this->comparativo('&em_destaque=1')));
        $this->assertCount(1, $this->actingAs($this->gerente, 'sanctum')->getJson('/api/indicadores/series?em_destaque=1')->assertOk()->json('data'));

        $custos = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/custos?em_destaque=1')->assertOk();
        $this->assertSame(1, $custos->json('resumo.quantidade_lotes'));
        $this->assertSame(['em_uso' => 1, 'limite' => 10], $custos->json('destaques'));

        $csv = $this->actingAs($this->gerente, 'sanctum')->get('/api/relatorios/producao?formato=csv&em_destaque=1')->assertOk()->streamedContent();
        $this->assertStringContainsString('Polpa de Manga', $csv);
        $this->assertStringNotContainsString('Polpa de Caju', $csv);

        $html = app(DocumentoPeriodoService::class)->html(FiltroDeLotes::de(['em_destaque' => true]), $this->gerente);
        $this->assertStringContainsString('Produtos em destaque', $html);
        $this->assertStringNotContainsString('Polpa de Caju', $html);
    }

    public function test_em_destaque_sem_nenhum_produto_destacado_responde_vazio_e_diz_que_nao_ha_destaques(): void
    {
        $this->lote($this->produto('Polpa de Caju'));

        $resposta = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/indicadores?em_destaque=1')->assertOk();

        $this->assertSame(0, $resposta->json('data.quantidade_lotes'));
        $this->assertSame(0, $resposta->json('destaques.em_uso'));
    }

    public function test_em_destaque_invalido_responde_422_nas_tres_rotas(): void
    {
        foreach (self::ROTAS_COM_FILTRO as $rota) {
            $this->actingAs($this->gerente, 'sanctum')->getJson("{$rota}?em_destaque=talvez")
                ->assertUnprocessable()->assertJsonValidationErrors('em_destaque');
            $this->actingAs($this->gerente, 'sanctum')->getJson("{$rota}?em_destaque[]=1")
                ->assertUnprocessable()->assertJsonValidationErrors('em_destaque');
        }
    }

    public function test_em_destaque_junto_com_um_produto_e_recusado_nas_tres_rotas(): void
    {
        $produto = $this->produto('Polpa de Manga', destaque: true);

        foreach (self::ROTAS_COM_FILTRO as $rota) {
            $this->actingAs($this->gerente, 'sanctum')->getJson("{$rota}?em_destaque=1&produto_id={$produto->id}")
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['produto_id' => 'Escolha um produto ou os produtos em destaque, não os dois.']);
            $this->actingAs($this->gerente, 'sanctum')->getJson("{$rota}?em_destaque=0&produto_id={$produto->id}")->assertOk();
        }
    }

    public function test_o_pdf_explica_os_destacados_e_marca_as_linhas(): void
    {
        foreach (range(1, 3) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Destaque %02d', $i), destaque: true)), 1);
        }
        $this->produto('Destaque Parado', destaque: true);
        foreach (range(1, 12) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i))), $i * 10);
        }
        $this->actingAs($this->gerente, 'sanctum');

        $html = preg_replace('/\s+/', ' ', app(DocumentoPeriodoService::class)->html(FiltroDeLotes::de([]), $this->gerente));

        $this->assertStringContainsString('Mostrando 10 de 16 produtos: os 4 em destaque e os 6 que mais saíram para os clientes em todo o histórico, medidos em kg.', $html);
        $this->assertStringContainsString('Destaque 01 <span class="marca">(em destaque)</span>', $html);
        $this->assertStringContainsString('Destaque Parado <span class="marca">(em destaque, sem lote no período)</span>', $html);
    }
}
