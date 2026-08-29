<?php

namespace Tests\Unit;

use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteCusto;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\User;
use App\Services\CustoService;
use App\Services\IndicadorService;
use App\Services\LoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Testes das rotinas criticas de derivacao: custo do lote, custo unitario,
 * rendimento e desperdicio. Sao as formulas que sustentam todo o painel
 * gerencial — se elas estiverem erradas, o sistema inteiro mente.
 */
class DerivacaoTest extends TestCase
{
    use RefreshDatabase;

    private function loteComMateriasPrimas(float $produzido, array $linhas, array $custos = []): Lote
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

        foreach ($custos as $custo) {
            LoteCusto::factory()->create([
                'lote_id' => $lote->id,
                'tipo' => $custo['tipo'],
                'valor' => $custo['valor'],
            ]);
        }

        return $lote->fresh();
    }

    // ============================================================ Custos

    public function test_custo_total_soma_materia_prima_e_demais_custos(): void
    {
        $lote = $this->loteComMateriasPrimas(372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85, 'principal' => true],
            ['quantidade' => 373, 'custo_unitario' => 0.45],
        ], [
            ['tipo' => 'mao_de_obra', 'valor' => 130.00],
            ['tipo' => 'indireto', 'valor' => 45.50],
        ]);

        $custos = app(CustoService::class)->paraLote($lote);

        $this->assertSame(1877.85, $custos['custo_materia_prima']);
        $this->assertSame(175.50, $custos['custo_outros']);
        $this->assertSame(2053.35, $custos['custo_total']);
    }

    public function test_composicao_traz_todos_os_tipos_mesmo_zerados(): void
    {
        $lote = $this->loteComMateriasPrimas(100, [
            ['quantidade' => 200, 'custo_unitario' => 1, 'principal' => true],
        ], [
            ['tipo' => 'mao_de_obra', 'valor' => 50],
        ]);

        $porTipo = app(CustoService::class)->paraLote($lote)['custo_por_tipo'];

        $this->assertSame(['mao_de_obra', 'indireto', 'outro'], array_keys($porTipo));
        $this->assertSame(50.0, $porTipo['mao_de_obra']);
        $this->assertSame(0.0, $porTipo['indireto']);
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
     * meio nao pode deixar um lote sem materia-prima no banco — isso seria um
     * registro sem rastreabilidade e com custo subestimado.
     */
    public function test_falha_no_meio_da_gravacao_nao_deixa_lote_parcial(): void
    {
        $produto = Produto::factory()->create();
        $materiaPrima = MateriaPrima::factory()->create();
        $usuario = User::factory()->create();

        $dados = [
            'produto_id' => $produto->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => now()->toDateString(),
            'materias_primas' => [[
                'materia_prima_id' => $materiaPrima->id,
                'fornecedor_id' => Fornecedor::factory()->create()->id,
                'lote_mp' => 'MA-001',
                'procedencia' => 'Origem',
                'principal' => true,
                'quantidade_utilizada' => 200,
                'custo_unitario' => 2.0,
            ]],
            // Tipo invalido: passaria pela validacao apenas se alguem chamasse
            // o servico direto, sem o FormRequest. O cast do enum entao falha
            // depois que o lote e as materias-primas ja foram inseridos.
            'custos' => [['tipo' => 'tipo_inexistente', 'descricao' => 'X', 'valor' => 10]],
        ];

        try {
            app(LoteService::class)->criar($dados, $usuario);
            $this->fail('Esperava excecao ao gravar custo com tipo invalido.');
        } catch (\Throwable) {
            // esperado
        }

        $this->assertDatabaseCount('lotes', 0);
        $this->assertDatabaseCount('lote_materias_primas', 0);
        $this->assertDatabaseCount('lote_custos', 0);
    }
}
