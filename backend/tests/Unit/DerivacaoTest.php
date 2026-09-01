<?php

namespace Tests\Unit;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\CustoService;
use App\Services\IndicadorService;
use App\Services\LoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testes das rotinas criticas de derivacao: custo de materia-prima, custo
 * unitario, rendimento e desperdicio. Sao as formulas que sustentam todo o
 * painel gerencial — se elas estiverem erradas, o sistema inteiro mente.
 */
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

    // ============================================================ Custos

    /**
     * O custo apurado e a soma das linhas de consumo, cada uma medida como
     * quantidade x preco pago. Nada alem disso entra na conta: mao de obra e
     * energia sairam do sistema porque so chegariam ao lote por rateio.
     */
    public function test_custo_soma_apenas_as_linhas_de_materia_prima(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
            ['quantidade' => 373, 'custo_unitario' => 0.45],
        ]);

        $custos = app(CustoService::class)->paraLote($lote);

        // 600 x 2,85 = 1710,00   e   373 x 0,45 = 167,85
        $this->assertSame(1877.85, $custos['custo_materia_prima']);
        $this->assertSame(5.0412, $custos['custo_unitario']);
    }

    /** Sem consumo registrado nao ha custo — zero, e nao erro. */
    public function test_lote_sem_materia_prima_tem_custo_zero(): void
    {
        $lote = $this->loteComMateriasPrimas(100, []);

        $custos = app(CustoService::class)->paraLote($lote);

        $this->assertSame(0.0, $custos['custo_materia_prima']);
        $this->assertSame(0.0, $custos['custo_unitario']);
    }

    /**
     * Duas casas fariam um insumo de R$ 0,0045 por unidade virar R$ 0,00 e
     * o custo unitario perder o sentido para produtos baratos.
     */
    public function test_custo_unitario_usa_quatro_casas(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
        ]);

        $this->assertSame(4.5906, app(CustoService::class)->paraLote($lote)['custo_unitario']);
    }

    // ======================================================= Indicadores

    /**
     * A base e a materia-prima PRINCIPAL. Somar 600 kg de fruta com 373
     * embalagens daria 62,08% contra 38,28% — numeros completamente
     * diferentes, e o segundo nao significa nada fisicamente.
     */
    public function test_rendimento_usa_apenas_a_materia_prima_principal(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
            ['quantidade' => 373, 'custo_unitario' => 0.45],
        ]);

        $indicadores = app(IndicadorService::class)->doLote($lote);

        $this->assertSame(62.08, $indicadores['rendimento_pct']);
        $this->assertSame(600.0, $indicadores['materia_prima_principal']);
        // O consumo (indicador 2) continua sendo a soma bruta: e um
        // somatorio, nao uma razao, entao misturar unidades nao distorce.
        $this->assertSame(973.0, $indicadores['consumo_materia_prima']);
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

    /**
     * Sem MP principal o indicador nao existe. Devolver zero sugeriria que o
     * rendimento foi nulo, que e uma afirmacao diferente de "nao da pra saber".
     */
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
        // Producao com adicao de agua: a saida excede a fruta de entrada.
        // Nao e erro, e a interface apenas destaca visualmente.
        $indicadores = app(IndicadorService::class)->rendimentoEDesperdicio(120, 100);

        $this->assertSame(120.0, $indicadores['rendimento_pct']);
        $this->assertSame(-20.0, $indicadores['desperdicio_pct']);
    }

    // ========================================================== Transacao

    /**
     * O lote e suas linhas sao gravados em uma unica transacao. Uma falha no
     * meio nao pode deixar um lote com materia-prima faltando no banco — isso
     * seria um registro sem rastreabilidade e com custo subestimado.
     */
    public function test_falha_no_meio_da_gravacao_nao_deixa_lote_parcial(): void
    {
        $produto = Produto::factory()->create();
        $usuario = User::factory()->create();
        $recebimento = Recebimento::factory()->create();

        $dados = [
            'produto_id' => $produto->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => now()->toDateString(),
            'materias_primas' => [
                [
                    'recebimento_id' => $recebimento->id,
                    'principal' => true,
                    'quantidade_utilizada' => 200,
                ],
                // Recebimento inexistente. Passaria pela validacao apenas se
                // alguem chamasse o servico direto, sem o FormRequest. A falha
                // acontece DEPOIS que o lote e a primeira linha ja foram
                // inseridos — que e exatamente o cenario que a transacao
                // precisa cobrir.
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
            // esperado
        }

        $this->assertDatabaseCount('lotes', 0);
        $this->assertDatabaseCount('lote_materias_primas', 0);
    }
}
