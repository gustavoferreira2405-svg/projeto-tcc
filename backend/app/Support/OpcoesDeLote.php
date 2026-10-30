<?php

namespace App\Support;

use App\Models\ExpedicaoItem;
use App\Models\Lote;
use Illuminate\Database\Eloquent\Builder;

final class OpcoesDeLote
{
    public function __construct(private readonly ?int $expedicaoEmEdicao = null) {}

    /** @return Builder<Lote> */
    public function consulta(): Builder
    {
        return Lote::query()
            ->select('lotes.*')
            ->selectSub($this->expedido(), 'expedido')
            ->with('produto');
    }

    /**
     * @param  Builder<Lote>  $consulta
     * @return Builder<Lote>
     */
    public function comSaldo(Builder $consulta): Builder
    {
        return $consulta->where('lotes.quantidade_produzida', '>', $this->expedido());
    }

    /** @return array<string, mixed> */
    public function item(Lote $lote): array
    {
        return [
            'id' => $lote->id,
            'codigo_lote' => $lote->codigo_lote,
            'produto' => ['id' => $lote->produto->id, 'nome' => $lote->produto->nome],
            'unidade_medida' => $lote->unidade_medida,
            'data_fabricacao' => $lote->data_fabricacao?->toDateString(),
            'data_validade' => $lote->data_validade?->toDateString(),
            'saldo' => Decimal::quantidade(round((float) $lote->quantidade_produzida - (float) $lote->getAttribute('expedido'), 4)),
        ];
    }

    /** @return Builder<ExpedicaoItem> */
    private function expedido(): Builder
    {
        return ExpedicaoItem::query()
            ->selectRaw('coalesce(sum(quantidade), 0)')
            ->whereColumn('expedicao_itens.lote_id', 'lotes.id')
            ->whereHas('expedicao')
            ->when($this->expedicaoEmEdicao, fn (Builder $q) => $q->where('expedicao_itens.expedicao_id', '!=', $this->expedicaoEmEdicao));
    }
}
