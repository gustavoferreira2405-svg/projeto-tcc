<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Support\FiltroDeLotes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Deriva o custo de materia-prima. Nada aqui e armazenado: os valores sao
 * recalculados a cada consulta a partir de lote_materias_primas.
 *
 * O QUE ESTE MODULO APURA, E O QUE ELE DELIBERADAMENTE NAO APURA
 *
 * Apura o CUSTO DIRETO DE MATERIA-PRIMA: quantidade_utilizada x custo_unitario,
 * onde a quantidade foi observada no lote e o preco e o efetivamente pago
 * naquela compra. Nao ha rateio nem estimativa — e apropriacao direta, e por
 * isso o numero e verificavel linha a linha.
 *
 * NAO apura mao de obra, energia, agua nem depreciacao. Essas despesas sao
 * medidas em base mensal e so chegariam a um lote especifico por um criterio de
 * rateio, que e escolha contabil do gestor e nao fato observado na producao.
 * Registra-las exigiria um lancamento paralelo — exatamente o que o sistema se
 * propoe a dispensar.
 *
 * Por isso o indicador se chama "custo de materia-prima", e nunca "custo de
 * producao": o nome declara o recorte. Com este numero em maos, o gestor aplica
 * fora do sistema o criterio de rateio que ele proprio conhece.
 */
class CustoService
{
    /**
     * @return array{
     *     custo_materia_prima: float,
     *     custo_unitario: float|null
     * }
     */
    public function paraLote(Lote $lote): array
    {
        $lote->loadMissing('materiasPrimas');

        $custoMateriaPrima = round(
            $lote->materiasPrimas->sum(fn ($mp) => (float) $mp->custo_total),
            2
        );

        $quantidadeProduzida = (float) $lote->quantidade_produzida;

        return [
            'custo_materia_prima' => $custoMateriaPrima,
            // 4 casas, e nao 2: um insumo de R$ 0,0045 por unidade viraria
            // R$ 0,00 e o custo unitario perderia o sentido.
            'custo_unitario' => $quantidadeProduzida > 0
                ? round($custoMateriaPrima / $quantidadeProduzida, 4)
                : null,
        ];
    }

    /** Custo de materia-prima de um lote, sem a composicao. Atalho para agregacoes. */
    public function totalDoLote(Lote $lote): float
    {
        return $this->paraLote($lote)['custo_materia_prima'];
    }

    /**
     * Custos lote a lote no periodo, para comparacao.
     *
     * A soma vem por subconsulta (withSum), e nao carregando as linhas de cada
     * lote em memoria: uma pagina de 15 lotes custaria centenas de linhas de
     * materia-prima so para somar uma coluna.
     *
     * @return LengthAwarePaginator<int, Lote>
     */
    public function comparativo(FiltroDeLotes $filtro, int $porPagina): LengthAwarePaginator
    {
        return $filtro->consulta()
            ->with('produto')
            ->withSum('materiasPrimas as soma_materia_prima', 'custo_total')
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

        $lotes = $filtro->consulta();
        $quantidadeLotes = (clone $lotes)->count();
        $volumeProduzido = round((float) (clone $lotes)->sum('quantidade_produzida'), 4);

        return [
            'quantidade_lotes' => $quantidadeLotes,
            'volume_produzido' => $volumeProduzido,
            'custo_materia_prima' => $custoMateriaPrima,
            // Media PONDERADA pela producao, nao media simples dos custos
            // unitarios: um lote de 1000 kg nao pode pesar o mesmo que um de
            // 10 kg. Ver docs/indicadores.md, indicador 6.
            'custo_unitario_medio' => $volumeProduzido > 0
                ? round($custoMateriaPrima / $volumeProduzido, 4)
                : null,
        ];
    }

    /**
     * Custos agregados por produto, para responder "qual produto consome mais
     * materia-prima por unidade produzida".
     *
     * Uma consulta so, com a soma por subconsulta correlacionada — agrupar em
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
                    ->withSum('materiasPrimas as soma_materia_prima', 'custo_total'),
                'lotes_com_custo'
            )
            ->join('produtos', 'produtos.id', '=', 'lotes_com_custo.produto_id')
            ->selectRaw('
                produtos.id as produto_id,
                produtos.nome as produto,
                produtos.unidade_medida,
                count(*) as quantidade_lotes,
                sum(lotes_com_custo.quantidade_produzida) as volume_produzido,
                sum(coalesce(lotes_com_custo.soma_materia_prima, 0)) as custo_materia_prima
            ')
            ->groupBy('produtos.id', 'produtos.nome', 'produtos.unidade_medida')
            ->orderBy('produtos.nome')
            ->get();

        return $linhas->map(function ($linha) {
            $custoMateriaPrima = round((float) $linha->custo_materia_prima, 2);
            $volume = round((float) $linha->volume_produzido, 4);

            return [
                'produto_id' => (int) $linha->produto_id,
                'produto' => $linha->produto,
                'unidade_medida' => $linha->unidade_medida,
                'quantidade_lotes' => (int) $linha->quantidade_lotes,
                'volume_produzido' => $volume,
                'custo_materia_prima' => $custoMateriaPrima,
                'custo_unitario_medio' => $volume > 0 ? round($custoMateriaPrima / $volume, 4) : null,
            ];
        })->all();
    }
}
