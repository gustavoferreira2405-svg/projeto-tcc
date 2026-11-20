<?php

namespace Tests\Feature;

use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\DocumentoPeriodoService;
use App\Support\FiltroDeLotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ComparativoDoPainelTest extends TestCase
{
    use RefreshDatabase;

    private const SOMAVEIS = ['quantidade_lotes', 'volume_produzido', 'consumo_materia_prima', 'materia_prima_principal', 'custo_materia_prima'];

    private User $gerente;

    private int $lotes = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create();
    }

    private function produto(string $nome, string $unidade = 'kg'): Produto
    {
        return Produto::factory()->create(['nome' => $nome, 'unidade_medida' => $unidade]);
    }

    private function lote(Produto $produto, float $produzido, float $principal, float $preco = 2.0, string $data = '2026-06-15', ?MateriaPrima $materia = null): Lote
    {
        $lote = Lote::factory()->create([
            'codigo_lote' => sprintf('LT-%04d', ++$this->lotes),
            'produto_id' => $produto->id,
            'quantidade_produzida' => $produzido,
            'unidade_medida' => $produto->unidade_medida,
            'data_fabricacao' => $data,
        ]);

        $linha = LoteMateriaPrima::factory();

        if ($materia !== null) {
            $linha = $linha->doRecebimento(Recebimento::factory()->create(['materia_prima_id' => $materia->id]));
        }

        $linha->create([
            'lote_id' => $lote->id,
            'principal' => true,
            'quantidade_utilizada' => $principal,
            'custo_unitario' => $preco,
            'custo_total' => round($principal * $preco, 2),
        ]);

        return $lote;
    }

    private function expedir(Lote $lote, float $quantidade, string $data = '2026-06-20'): Expedicao
    {
        $expedicao = Expedicao::factory()->create(['data_expedicao' => $data]);
        ExpedicaoItem::factory()->create(['expedicao_id' => $expedicao->id, 'lote_id' => $lote->id, 'quantidade' => $quantidade]);

        return $expedicao;
    }

    private function comparativo(string $consulta = 'agrupar_por=produto'): TestResponse
    {
        return $this->actingAs($this->gerente, 'sanctum')->getJson("/api/indicadores/comparativo?{$consulta}")->assertOk();
    }

    /** @return list<string> */
    private function rotulos(TestResponse $resposta): array
    {
        return array_column($resposta->json('data'), 'rotulo');
    }

    /** @return list<string> */
    private function nomes(string $formato, iterable $numeros): array
    {
        $nomes = [];
        foreach ($numeros as $numero) {
            $nomes[] = sprintf($formato, $numero);
        }

        return $nomes;
    }

    public function test_sem_destaque_os_10_lugares_vao_para_os_que_mais_sairam(): void
    {
        foreach (range(1, 12) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200), $i * 5);
        }

        $resposta = $this->comparativo();

        $this->assertEqualsCanonicalizing($this->nomes('Polpa %02d', range(3, 12)), $this->rotulos($resposta));
        $this->assertSame(12, $resposta->json('total_itens'));
        $this->assertSame(2, $resposta->json('outros.quantidade'));
        $this->assertSame('Outros 2 produtos', $resposta->json('outros.rotulo'));
        $this->assertSame('quantidade', $resposta->json('medida'));
        $this->assertSame('kg', $resposta->json('unidade_da_medida'));
    }

    public function test_mostrando_e_outros_contam_so_produtos_com_lote_no_periodo(): void
    {
        $antiga = $this->produto('Polpa Antiga');
        $this->expedir($this->lote($antiga, 500, 800, 2.0, '2026-05-10'), 400, '2026-06-20');
        $this->produto('Polpa Sem Lote');
        foreach (range(1, 11) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200), $i);
        }

        $resposta = $this->comparativo('agrupar_por=produto&data_inicio=2026-06-01&data_fim=2026-06-30');

        $this->assertSame(11, $resposta->json('total_itens'));
        $this->assertCount(10, $resposta->json('data'));
        $this->assertSame(1, $resposta->json('outros.quantidade'));
        $this->assertSame('Outro produto', $resposta->json('outros.rotulo'));
        $this->assertNotContains('Polpa Antiga', $this->rotulos($resposta));
        $this->assertNotContains('Polpa Sem Lote', $this->rotulos($resposta));
    }

    public function test_empate_e_nenhuma_expedicao_seguem_o_custo_e_depois_o_nome(): void
    {
        foreach (range(1, 12) as $i) {
            $this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, $i > 6 ? 300 : 100);
        }

        $primeira = $this->comparativo();
        $segunda = $this->comparativo();

        $this->assertEqualsCanonicalizing($this->nomes('Polpa %02d', [1, 2, 3, 4, 7, 8, 9, 10, 11, 12]), $this->rotulos($primeira));
        $this->assertSame($this->rotulos($primeira), $this->rotulos($segunda));
    }

    public function test_com_unidades_misturadas_mede_em_reais_de_materia_prima(): void
    {
        foreach (range(1, 10) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Queijo %02d', $i)), 100, 100, 1.0), $i);
        }
        $this->expedir($this->lote($this->produto('Leite integral', 'L'), 100, 200, 3.0), 0.5);

        $resposta = $this->comparativo();

        $this->assertSame('reais_de_materia_prima', $resposta->json('medida'));
        $this->assertNull($resposta->json('unidade_da_medida'));
        $this->assertContains('Leite integral', $this->rotulos($resposta));
        $this->assertNotContains('Queijo 01', $this->rotulos($resposta));
    }

    public function test_outros_com_unidades_misturadas_mostram_so_o_custo_e_a_contagem(): void
    {
        foreach (range(1, 10) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Queijo %02d', $i)), 100, 100), 50 + $i);
        }
        $this->expedir($this->lote($this->produto('Ricota'), 100, 100), 1);
        $this->expedir($this->lote($this->produto('Leite integral', 'L'), 100, 150), 1);

        $outros = $this->comparativo()->json('outros');

        $this->assertSame(2, $outros['quantidade']);
        $this->assertTrue($outros['unidades_misturadas']);
        $this->assertNull($outros['unidade_medida']);
        $this->assertSame(2, $outros['quantidade_lotes']);
        $this->assertSame('500.00', $outros['custo_materia_prima']);
        foreach (['volume_produzido', 'consumo_materia_prima', 'materia_prima_principal', 'rendimento_pct', 'desperdicio_pct', 'custo_unitario_medio'] as $campo) {
            $this->assertNull($outros[$campo], $campo);
        }
    }

    public function test_rendimento_e_custo_por_unidade_dos_outros_saem_dos_totais(): void
    {
        foreach (range(1, 10) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200), 50 + $i);
        }
        $this->expedir($this->lote($this->produto('Polpa A'), 100, 400, 2.0), 1);
        $this->expedir($this->lote($this->produto('Polpa B'), 300, 500, 2.0), 2);

        $outros = $this->comparativo()->json('outros');

        $this->assertSame(2, $outros['quantidade']);
        $this->assertFalse($outros['unidades_misturadas']);
        $this->assertSame('kg', $outros['unidade_medida']);
        $this->assertSame('400.0000', $outros['volume_produzido']);
        $this->assertSame('44.44', $outros['rendimento_pct']);
        $this->assertSame('55.56', $outros['desperdicio_pct']);
        $this->assertSame('4.5000', $outros['custo_unitario_medio']);
    }

    public function test_expedicao_excluida_e_lote_excluido_nao_contam(): void
    {
        foreach (range(1, 10) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200), 10 + $i);
        }
        $this->expedir($this->lote($this->produto('Polpa Expedição Excluída'), 100, 200), 1000)->delete();
        $comLoteExcluido = $this->produto('Polpa Lote Excluído');
        $loteExcluido = $this->lote($comLoteExcluido, 100, 200);
        $this->expedir($loteExcluido, 1000);
        $loteExcluido->delete();

        $resposta = $this->comparativo();

        $this->assertNotContains('Polpa Expedição Excluída', $this->rotulos($resposta));
        $this->assertNotContains('Polpa Lote Excluído', $this->rotulos($resposta));
        $this->assertSame(11, $resposta->json('total_itens'));
        $this->assertSame(1, $resposta->json('outros.quantidade'));
    }

    public function test_o_que_saiu_conta_as_expedicoes_do_periodo_e_sem_periodo_todo_o_historico(): void
    {
        foreach (range(1, 10) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200, 2.0, '2026-06-10'), $i);
        }
        $this->expedir($this->lote($this->produto('Polpa Julho'), 100, 200, 2.0, '2026-06-10'), 1000, '2026-07-10');

        $noPeriodo = $this->comparativo('agrupar_por=produto&data_inicio=2026-06-01&data_fim=2026-06-30');
        $semPeriodo = $this->comparativo();

        $this->assertNotContains('Polpa Julho', $this->rotulos($noPeriodo));
        $this->assertContains('Polpa Julho', $this->rotulos($semPeriodo));
        $this->assertNotContains('Polpa 01', $this->rotulos($semPeriodo));
    }

    public function test_a_conta_fecha_com_a_mesma_unidade(): void
    {
        foreach (range(1, 13) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 10 * $i, 20 * $i, 1.5), $i);
        }

        $comparativo = $this->comparativo();
        $resumo = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/indicadores')->assertOk()->json('data');

        foreach (self::SOMAVEIS as $campo) {
            $soma = array_sum(array_map('floatval', array_column($comparativo->json('data'), $campo))) + (float) $comparativo->json("outros.{$campo}");
            $this->assertEqualsWithDelta((float) $resumo[$campo], $soma, 0.001, $campo);
        }
    }

    public function test_a_conta_fecha_com_unidades_misturadas_na_quantidade_de_lotes_e_no_custo(): void
    {
        foreach (range(1, 13) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Produto %02d', $i), $i % 2 ? 'kg' : 'L'), 10 * $i, 20 * $i, 1.5), $i);
        }

        $comparativo = $this->comparativo();
        $resumo = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/indicadores')->assertOk()->json('data');

        $this->assertTrue($comparativo->json('outros.unidades_misturadas'));
        $this->assertNull($comparativo->json('outros.volume_produzido'));
        foreach (['quantidade_lotes', 'custo_materia_prima'] as $campo) {
            $soma = array_sum(array_map('floatval', array_column($comparativo->json('data'), $campo))) + (float) $comparativo->json("outros.{$campo}");
            $this->assertEqualsWithDelta((float) $resumo[$campo], $soma, 0.001, $campo);
        }
    }

    public function test_as_barras_vem_do_maior_para_o_menor_no_indicador_escolhido(): void
    {
        foreach ([300, 100, 500, 200] as $i => $produzido) {
            $this->lote($this->produto("Polpa {$i}"), $produzido, 1000);
        }

        $porVolume = $this->comparativo('agrupar_por=produto&ordenar_por=volume_produzido');

        $this->assertSame(['500.0000', '300.0000', '200.0000', '100.0000'], array_column($porVolume->json('data'), 'volume_produzido'));
        $this->assertSame('volume_produzido', $porVolume->json('ordenar_por'));
        $this->assertNull($porVolume->json('outros'));
    }

    public function test_ordenar_por_aceita_so_os_indicadores_do_grafico(): void
    {
        $this->lote($this->produto('Polpa de Manga'), 100, 200);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/indicadores/comparativo?agrupar_por=produto&ordenar_por=password')
            ->assertStatus(422)
            ->assertJsonValidationErrors('ordenar_por');
        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/indicadores/comparativo?agrupar_por=produto&ordenar_por[]=rendimento_pct')
            ->assertStatus(422)
            ->assertJsonValidationErrors('ordenar_por');

        $this->assertSame('custo_materia_prima', $this->comparativo('agrupar_por=produto&ordenar_por=')->json('ordenar_por'));
        $this->assertSame('custo_materia_prima', $this->comparativo()->json('ordenar_por'));
    }

    public function test_por_lote_mostra_10_os_outros_e_o_total(): void
    {
        $produto = $this->produto('Polpa de Manga');
        foreach (range(1, 12) as $i) {
            $this->lote($produto, 100, 100 * $i);
        }

        $resposta = $this->comparativo('agrupar_por=lote&ordenar_por=custo_materia_prima');

        $this->assertCount(10, $resposta->json('data'));
        $this->assertSame('LT-0012', $resposta->json('data.0.rotulo'));
        $this->assertSame(12, $resposta->json('total_itens'));
        $this->assertSame(2, $resposta->json('outros.quantidade'));
        $this->assertSame('Outros 2 lotes', $resposta->json('outros.rotulo'));
        $this->assertSame(2, $resposta->json('outros.quantidade_lotes'));
        $this->assertSame('600.00', $resposta->json('outros.custo_materia_prima'));
        $this->assertNull($resposta->json('medida'));
    }

    public function test_por_materia_prima_mostra_10_os_outros_e_o_total(): void
    {
        $produto = $this->produto('Polpa mista');
        foreach (range(1, 12) as $i) {
            $materia = MateriaPrima::factory()->create(['nome' => sprintf('Fruta %02d', $i), 'unidade_medida' => 'kg']);
            $this->lote($produto, 100, 10 * $i, 1.0, '2026-06-15', $materia);
        }

        $resposta = $this->comparativo('agrupar_por=materia_prima&ordenar_por=custo_materia_prima');

        $this->assertCount(10, $resposta->json('data'));
        $this->assertSame('Fruta 12', $resposta->json('data.0.rotulo'));
        $this->assertSame(12, $resposta->json('total_itens'));
        $this->assertSame(2, $resposta->json('outros.quantidade'));
        $this->assertSame('Outras 2 matérias-primas', $resposta->json('outros.rotulo'));
        $this->assertSame('30.00', $resposta->json('outros.custo_materia_prima'));
        $this->assertSame('30.0000', $resposta->json('outros.consumo_materia_prima'));
    }

    public function test_o_pdf_do_periodo_usa_a_mesma_escolha_da_tela(): void
    {
        foreach (range(1, 12) as $i) {
            $this->expedir($this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200), $i * 5);
        }

        $tela = $this->comparativo();
        $this->actingAs($this->gerente, 'sanctum');
        $dados = app(DocumentoPeriodoService::class)->dados(FiltroDeLotes::de([]), $this->gerente);
        $html = app(DocumentoPeriodoService::class)->html(FiltroDeLotes::de([]), $this->gerente);

        $this->assertSame(array_column($tela->json('data'), 'id'), array_column($dados['por_produto']['itens'], 'id'));
        $this->assertStringContainsString('Mostrando 10 de 12 produtos', $html);
        $this->assertStringContainsString('Outros 2 produtos', $html);
    }

    public function test_o_csv_continua_com_todos_os_lotes(): void
    {
        foreach (range(1, 12) as $i) {
            $this->lote($this->produto(sprintf('Polpa %02d', $i)), 100, 200);
        }

        $csv = $this->actingAs($this->gerente, 'sanctum')->get('/api/relatorios/producao?formato=csv')->assertOk()->streamedContent();

        foreach (range(1, 12) as $i) {
            $this->assertStringContainsString(sprintf('LT-%04d', $i), $csv);
        }
    }
}
