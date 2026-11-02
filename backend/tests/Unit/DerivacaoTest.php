<?php

namespace Tests\Unit;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\CustoService;
use App\Services\IndicadorService;
use App\Services\LoteService;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DerivacaoTest extends TestCase
{
    use RefreshDatabase;

    private function loteComMateriasPrimas(float $produzido, array $linhas): Lote
    {
        $lote = Lote::factory()->create(['quantidade_produzida' => $produzido]);

        foreach ($linhas as $linha) {
            LoteMateriaPrima::factory()->create([
                'lote_id' => $lote->id,
                'quantidade_utilizada' => $linha['quantidade'],
                'custo_unitario' => $linha['custo_unitario'],
                'custo_total' => round($linha['quantidade'] * $linha['custo_unitario'], 2),
                'principal' => $linha['principal'] ?? false,
            ]);
        }

        return $lote->fresh();
    }

    public function test_custo_soma_apenas_as_linhas_de_materia_prima(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
            ['quantidade' => 373, 'custo_unitario' => 0.45],
        ]);

        $custos = app(CustoService::class)->paraLote($lote);

        $this->assertSame(1877.85, $custos['custo_materia_prima']);
        $this->assertSame(5.0412, $custos['custo_unitario']);
    }

    public function test_lote_sem_materia_prima_tem_custo_zero(): void
    {
        $lote = $this->loteComMateriasPrimas(100, []);

        $custos = app(CustoService::class)->paraLote($lote);

        $this->assertSame(0.0, $custos['custo_materia_prima']);
        $this->assertSame(0.0, $custos['custo_unitario']);
    }

    public function test_custo_unitario_usa_quatro_casas(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
        ]);

        $this->assertSame(4.5906, app(CustoService::class)->paraLote($lote)['custo_unitario']);
    }

    public function test_rendimento_usa_apenas_a_materia_prima_principal(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
            ['quantidade' => 373, 'custo_unitario' => 0.45],
        ]);

        $indicadores = app(IndicadorService::class)->doLote($lote);

        $this->assertSame(62.08, $indicadores['rendimento_pct']);
        $this->assertSame(600.0, $indicadores['materia_prima_principal']);

        $this->assertSame(973.0, $indicadores['consumo_materia_prima']);
    }

    public function test_rendimento_soma_a_materia_prima_principal_de_varios_recebimentos(): void
    {
        $manga = MateriaPrima::factory()->create();
        $lote = Lote::factory()->create(['quantidade_produzida' => 93]);

        foreach ([[100, true], [50, false]] as [$quantidade, $principal]) {
            LoteMateriaPrima::factory()
                ->doRecebimento(Recebimento::factory()->create(['materia_prima_id' => $manga->id]))
                ->create(['lote_id' => $lote->id, 'quantidade_utilizada' => $quantidade, 'principal' => $principal]);
        }
        LoteMateriaPrima::factory()->secundaria()->create(['lote_id' => $lote->id, 'quantidade_utilizada' => 93]);

        $indicadores = app(IndicadorService::class)->doLote($lote->fresh());

        $this->assertSame(150.0, $indicadores['materia_prima_principal']);
        $this->assertSame(62.0, $indicadores['rendimento_pct']);
        $this->assertSame(38.0, $indicadores['desperdicio_pct']);
        $this->assertSame(243.0, $indicadores['consumo_materia_prima']);
    }

    public function test_desperdicio_complementa_o_rendimento(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
        ]);

        $indicadores = app(IndicadorService::class)->doLote($lote);

        $this->assertSame(37.92, $indicadores['desperdicio_pct']);
        $this->assertSame(100.0, $indicadores['rendimento_pct'] + $indicadores['desperdicio_pct']);
    }

    public function test_sem_materia_prima_principal_o_rendimento_e_nulo(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => false],
        ]);

        $indicadores = app(IndicadorService::class)->doLote($lote);

        $this->assertNull($indicadores['rendimento_pct']);
        $this->assertNull($indicadores['desperdicio_pct']);
    }

    public function test_nunca_divide_por_zero(): void
    {
        $servico = app(IndicadorService::class);

        $this->assertNull($servico->rendimentoEDesperdicio(100, 0)['rendimento_pct']);
        $this->assertNull($servico->rendimentoEDesperdicio(100, null)['rendimento_pct']);
    }

    public function test_rendimento_acima_de_cem_e_valido(): void
    {
        $indicadores = app(IndicadorService::class)->rendimentoEDesperdicio(120, 100);

        $this->assertSame(120.0, $indicadores['rendimento_pct']);
        $this->assertSame(-20.0, $indicadores['desperdicio_pct']);
    }

    public function test_falha_no_meio_da_gravacao_nao_deixa_lote_parcial(): void
    {
        $produto = Produto::factory()->create();
        $usuario = User::factory()->create();
        $recebimento = Recebimento::factory()->create();

        $dados = [
            'produto_id' => $produto->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => Limites::hoje()->toDateString(),
            'materias_primas' => [
                [
                    'recebimento_id' => $recebimento->id,
                    'principal' => true,
                    'quantidade_utilizada' => 200,
                ],

                [
                    'recebimento_id' => $recebimento->id + 9999,
                    'quantidade_utilizada' => 50,
                ],
            ],
        ];

        try {
            app(LoteService::class)->criar($dados, $usuario);
            $this->fail('Esperava excecao ao gravar linha com recebimento inexistente.');
        } catch (\Throwable) {
        }

        $this->assertDatabaseCount('lotes', 0);
        $this->assertDatabaseCount('lote_materias_primas', 0);
    }
}
