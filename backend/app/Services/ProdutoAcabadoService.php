<?php

namespace App\Services;

use App\Models\ExpedicaoItem;
use App\Models\Lote;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class ProdutoAcabadoService
{
    /**
     * @param  array<int, int>  $loteIds
     * @return array<int, float>
     */
    public function expedidoPorLote(array $loteIds, ?int $ignorarExpedicaoId = null): array
    {
        if ($loteIds === []) {
            return [];
        }

        return ExpedicaoItem::query()
            ->whereIn('lote_id', $loteIds)
            ->whereHas('expedicao')
            ->when($ignorarExpedicaoId, fn (Builder $q) => $q->where('expedicao_id', '!=', $ignorarExpedicaoId))
            ->selectRaw('lote_id, sum(quantidade) as total')
            ->groupBy('lote_id')
            ->pluck('total', 'lote_id')
            ->map(fn ($total) => round((float) $total, 4))
            ->all();
    }

    /** @return Builder<Lote> */
    public function lotesComSaldo(?int $produtoId = null): Builder
    {
        return Lote::query()
            ->with('produto')
            ->withSum('itensExpedidos as quantidade_expedida', 'quantidade')
            ->doProduto($produtoId)
            ->whereRaw('lotes.quantidade_produzida > (
                select coalesce(sum(ei.quantidade), 0)
                  from expedicao_itens ei
                  join expedicoes e on e.id = ei.expedicao_id and e.deleted_at is null
                 where ei.lote_id = lotes.id
            )')
            ->orderByRaw('lotes.data_validade asc nulls last')
            ->orderBy('lotes.data_fabricacao');
    }

    /** @return array<int, array<string, mixed>> */
    public function resumoPorProduto(): array
    {
        $lotes = Lote::query()
            ->with('produto')
            ->withSum('itensExpedidos as quantidade_expedida', 'quantidade')
            ->get();

        return $lotes
            ->groupBy('produto_id')
            ->map(function (Collection $doProduto) {
                $produto = $doProduto->first()->produto;
                $produzido = round($doProduto->sum(fn (Lote $l) => (float) $l->quantidade_produzida), 4);
                $expedido = round($doProduto->sum(fn (Lote $l) => $l->quantidadeExpedida()), 4);
                $comSaldo = $doProduto->filter(fn (Lote $l) => $l->saldoDeProduto() > 0);

                return [
                    'produto_id' => $produto->id,
                    'produto' => $produto->nome,
                    'unidade_medida' => $produto->unidade_medida,
                    'quantidade_produzida' => $produzido,
                    'quantidade_expedida' => $expedido,
                    'saldo' => round($produzido - $expedido, 4),
                    'lotes_com_saldo' => $comSaldo->count(),
                    'lotes_vencidos_com_saldo' => $comSaldo
                        ->filter(fn (Lote $l) => $l->data_validade !== null && $l->data_validade->lt(Carbon::today()))
                        ->count(),
                ];
            })
            ->sortBy('produto')
            ->values()
            ->all();
    }
}
