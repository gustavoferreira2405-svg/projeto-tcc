<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Support\FiltroDeLotes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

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

            'custo_unitario' => $quantidadeProduzida > 0
                ? round($custoMateriaPrima / $quantidadeProduzida, 4)
                : null,
        ];
    }

    public function totalDoLote(Lote $lote): float
    {
        return $this->paraLote($lote)['custo_materia_prima'];
    }

    /** @return LengthAwarePaginator<int, Lote> */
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

    /** @return array<string, mixed> */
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

            'custo_unitario_medio' => $volumeProduzido > 0
                ? round($custoMateriaPrima / $volumeProduzido, 4)
                : null,
        ];
    }

    /** @return array<int, array<string, mixed>> */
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
