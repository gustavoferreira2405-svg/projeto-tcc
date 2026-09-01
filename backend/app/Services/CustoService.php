<?php

namespace App\Services;

use App\Enums\TipoCusto;
use App\Models\Lote;
use App\Models\LoteCusto;
use App\Models\LoteMateriaPrima;
use App\Support\FiltroDeLotes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Deriva os custos de um lote. Nada aqui e armazenado: os valores sao
 * recalculados a cada consulta a partir de lote_materias_primas e lote_custos.
 *
 * DUAS NATUREZAS DE CUSTO, e a distincao importa metodologicamente:
 *
 *   APURADO   custo_materia_prima. Sai de quantidade_utilizada x custo_unitario,
 *             ou seja, do que foi efetivamente medido no lote e do preco pago
 *             naquela compra. Nao ha rateio: e apropriacao direta.
 *
 *   ATRIBUIDO custo_outros (mao de obra, indiretos, outros). Sao valores que o
 *             gestor informa no registro do lote. Energia e agua sao apuradas
 *             em base mensal, e imputa-las a um lote depende de um criterio de
 *             rateio. O sistema NAO arbitra esse criterio nem calcula esses
 *             valores — apenas registra o que foi informado.
 *
 * Por isso o custo_total nao e chamado de "custo real": e a soma de uma parcela
 * medida com uma parcela atribuida. A proporcao entre as duas e devolvida em
 * participacao_materia_prima_pct, para que a interface possa mostrar quanto do
 * numero e medicao e quanto e criterio do gestor.
 *
 * O custo de materia-prima entra EXCLUSIVAMENTE por lote_materias_primas.
 * O enum TipoCusto nao tem o caso 'materia_prima' justamente para que nao
 * exista caminho de dupla contagem. Ver docs/indicadores.md, indicador 5.
 */
class CustoService
{
    /**
     * @return array{
     *     custo_materia_prima: float,
     *     custo_por_tipo: array<string, float>,
     *     custo_outros: float,
     *     custo_total: float,
     *     custo_unitario: float|null
     * }
     */
    public function paraLote(Lote $lote): array
    {
        $lote->loadMissing(['materiasPrimas', 'custos']);

        $custoMateriaPrima = round(
            $lote->materiasPrimas->sum(fn ($mp) => (float) $mp->custo_total),
            2
        );

        // Todos os tipos aparecem, mesmo zerados: a interface monta a
        // composicao do custo sem precisar saber quais tipos existem.
        $custoPorTipo = [];
        foreach (TipoCusto::cases() as $tipo) {
            $custoPorTipo[$tipo->value] = round(
                $lote->custos->where('tipo', $tipo)->sum(fn ($c) => (float) $c->valor),
                2
            );
        }

        $custoOutros = round(array_sum($custoPorTipo), 2);
        $custoTotal = round($custoMateriaPrima + $custoOutros, 2);

        $quantidadeProduzida = (float) $lote->quantidade_produzida;

        return [
            'custo_materia_prima' => $custoMateriaPrima,
            'custo_por_tipo' => $custoPorTipo,
            'custo_outros' => $custoOutros,
            'custo_total' => $custoTotal,
            // 4 casas, e nao 2: um insumo de R$ 0,0045 por unidade viraria
            // R$ 0,00 e o custo unitario perderia o sentido.
            'custo_unitario' => $quantidadeProduzida > 0
                ? round($custoTotal / $quantidadeProduzida, 4)
                : null,
        ];
    }

    /** Custo total de um lote, sem a composicao. Atalho para agregacoes. */
    public function totalDoLote(Lote $lote): float
    {
        return $this->paraLote($lote)['custo_total'];
    }

    /**
     * Custos lote a lote no periodo, para comparacao.
     *
     * As somas vem por subconsulta (withSum), e nao carregando as linhas de
     * cada lote em memoria: uma pagina de 15 lotes custaria centenas de linhas
     * de materia-prima so para somar tres colunas.
     *
     * @return LengthAwarePaginator<int, Lote>
     */
    public function comparativo(FiltroDeLotes $filtro, int $porPagina): LengthAwarePaginator
    {
        return $filtro->consulta()
            ->with('produto')
            ->withSum('materiasPrimas as soma_materia_prima', 'custo_total')
            ->withSum('custos as soma_outros_custos', 'valor')
            ->orderByDesc('data_fabricacao')
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * Totais do periodo inteiro, nao apenas da pagina exibida.
     *
     * @return array<string, mixed>
     */
    public function resumoDoPeriodo(FiltroDeLotes $filtro): array
    {
        $custoMateriaPrima = round(
            (float) LoteMateriaPrima::whereHas('lote', $filtro->paraRelacaoLote())->sum('custo_total'),
            2
        );

        $custoPorTipo = [];
        $somasPorTipo = LoteCusto::whereHas('lote', $filtro->paraRelacaoLote())
            ->selectRaw('tipo, sum(valor) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        foreach (TipoCusto::cases() as $tipo) {
            $custoPorTipo[$tipo->value] = round((float) ($somasPorTipo[$tipo->value] ?? 0), 2);
        }

        $custoOutros = round(array_sum($custoPorTipo), 2);
        $custoTotal = round($custoMateriaPrima + $custoOutros, 2);

        $lotes = $filtro->consulta();
        $quantidadeLotes = (clone $lotes)->count();
        $volumeProduzido = round((float) (clone $lotes)->sum('quantidade_produzida'), 4);

        return [
            'quantidade_lotes' => $quantidadeLotes,
            'volume_produzido' => $volumeProduzido,
            'custo_materia_prima' => $custoMateriaPrima,
            'custo_por_tipo' => $custoPorTipo,
            'custo_outros' => $custoOutros,
            'custo_total' => $custoTotal,
            // Media PONDERADA pela producao, nao media simples dos custos
            // unitarios: um lote de 1000 kg nao pode pesar o mesmo que um de
            // 10 kg. Ver docs/indicadores.md, indicador 6.
            'custo_unitario_medio' => $volumeProduzido > 0
                ? round($custoTotal / $volumeProduzido, 4)
                : null,
        ];
    }

    /**
     * Custos agregados por produto, para responder "qual produto sai mais caro".
     *
     * Uma consulta so, com as somas por subconsulta correlacionada — agrupar em
     * PHP exigiria carregar todos os lotes do periodo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function porProduto(FiltroDeLotes $filtro): array
    {
        $linhas = DB::query()
            ->fromSub(
                $filtro->consulta()
                    ->select('lotes.id', 'lotes.produto_id', 'lotes.quantidade_produzida')
                    ->withSum('materiasPrimas as soma_materia_prima', 'custo_total')
                    ->withSum('custos as soma_outros_custos', 'valor'),
                'lotes_com_custo'
            )
            ->join('produtos', 'produtos.id', '=', 'lotes_com_custo.produto_id')
            ->selectRaw('
                produtos.id as produto_id,
                produtos.nome as produto,
                produtos.unidade_medida,
                count(*) as quantidade_lotes,
                sum(lotes_com_custo.quantidade_produzida) as volume_produzido,
                sum(coalesce(lotes_com_custo.soma_materia_prima, 0)) as custo_materia_prima,
                sum(coalesce(lotes_com_custo.soma_outros_custos, 0)) as custo_outros
            ')
            ->groupBy('produtos.id', 'produtos.nome', 'produtos.unidade_medida')
            ->orderBy('produtos.nome')
            ->get();

        return $linhas->map(function ($linha) {
            $custoTotal = round((float) $linha->custo_materia_prima + (float) $linha->custo_outros, 2);
            $volume = round((float) $linha->volume_produzido, 4);

            return [
                'produto_id' => (int) $linha->produto_id,
                'produto' => $linha->produto,
                'unidade_medida' => $linha->unidade_medida,
                'quantidade_lotes' => (int) $linha->quantidade_lotes,
                'volume_produzido' => $volume,
                'custo_materia_prima' => round((float) $linha->custo_materia_prima, 2),
                'custo_outros' => round((float) $linha->custo_outros, 2),
                'custo_total' => $custoTotal,
                'custo_unitario_medio' => $volume > 0 ? round($custoTotal / $volume, 4) : null,
            ];
        })->all();
    }
}
