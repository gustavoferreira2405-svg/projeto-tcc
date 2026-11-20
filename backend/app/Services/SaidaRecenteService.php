<?php

namespace App\Services;

use App\Models\Expedicao;
use App\Support\Limites;

class SaidaRecenteService
{
    public function dias(): int
    {
        return (int) config('painel.dias_do_que_saiu');
    }

    /**
     * @param  list<int>  $produtos
     * @return array<int, array{quantidade: float, expedicoes: int}>
     */
    public function porProduto(array $produtos): array
    {
        if ($produtos === []) {
            return [];
        }

        return Expedicao::query()
            ->join('expedicao_itens', 'expedicao_itens.expedicao_id', '=', 'expedicoes.id')
            ->join('lotes', 'lotes.id', '=', 'expedicao_itens.lote_id')
            ->whereNull('lotes.deleted_at')
            ->whereIn('lotes.produto_id', $produtos)
            ->whereDate('expedicoes.data_expedicao', '>=', Limites::hoje()->subDays($this->dias())->toDateString())
            ->groupBy('lotes.produto_id')
            ->selectRaw('lotes.produto_id, sum(expedicao_itens.quantidade) as quantidade, count(distinct expedicoes.id) as expedicoes')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $linha) => [
                (int) $linha->produto_id => ['quantidade' => (float) $linha->quantidade, 'expedicoes' => (int) $linha->expedicoes],
            ])
            ->all();
    }
}
