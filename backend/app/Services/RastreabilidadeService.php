<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class RastreabilidadeService
{
    /** @return array<string, mixed> */
    public function montante(Lote $lote): array
    {
        $lote->loadMissing([
            'produto',
            'usuario',
            'materiasPrimas.materiaPrima',
            'materiasPrimas.recebimento.fornecedor',
        ]);

        $alcance = $this->lotesPorRecebimento(
            $lote->materiasPrimas->pluck('recebimento_id')->all()
        );

        $origens = $lote->materiasPrimas->map(function (LoteMateriaPrima $linha) use ($alcance) {
            $recebimento = $linha->recebimento;

            return [
                'id' => $linha->id,
                'recebimento_id' => $recebimento->id,
                'materia_prima' => [
                    'id' => $linha->materiaPrima->id,
                    'nome' => $linha->materiaPrima->nome,
                    'unidade_medida' => $linha->materiaPrima->unidade_medida,
                ],
                'lote_mp' => $recebimento->numero_lote,
                'procedencia' => $recebimento->procedencia,
                'principal' => $linha->principal,
                'quantidade_utilizada' => $linha->quantidade_utilizada,
                'data_recebimento' => $recebimento->data_recebimento?->toDateString(),
                'data_validade_mp' => $recebimento->data_validade?->toDateString(),
                'fornecedor' => $recebimento->fornecedor ? [
                    'id' => $recebimento->fornecedor->id,
                    'nome' => $recebimento->fornecedor->nome,
                    'documento' => $recebimento->fornecedor->documento,
                    'contato' => $recebimento->fornecedor->contato,
                ] : null,

                'outros_lotes_afetados' => max(($alcance[$recebimento->id] ?? 1) - 1, 0),
            ];
        })->values();

        return [
            'lote' => $lote,
            'origens' => $origens,
            'resumo' => [
                'total_materias_primas' => $origens->count(),
                'fornecedores_envolvidos' => $lote->materiasPrimas
                    ->pluck('recebimento.fornecedor_id')->filter()->unique()->count(),
                'outros_lotes_alcancados' => $this->outrosLotesAlcancados($lote),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function jusante(Recebimento $recebimento): array
    {
        $recebimento->loadMissing(['materiaPrima', 'fornecedor']);

        $consumos = LoteMateriaPrima::query()
            ->where('recebimento_id', $recebimento->id)
            ->whereHas('lote')
            ->with(['lote.produto', 'lote.usuario'])
            ->get();

        $lotesAfetados = $consumos->map(fn (LoteMateriaPrima $consumo) => [
            'id' => $consumo->lote->id,
            'codigo_lote' => $consumo->lote->codigo_lote,
            'produto' => [
                'id' => $consumo->lote->produto->id,
                'nome' => $consumo->lote->produto->nome,
            ],
            'quantidade_produzida' => $consumo->lote->quantidade_produzida,
            'unidade_medida' => $consumo->lote->unidade_medida,
            'data_fabricacao' => $consumo->lote->data_fabricacao?->toDateString(),
            'data_validade' => $consumo->lote->data_validade?->toDateString(),
            'registrado_por' => $consumo->lote->usuario?->name,
            'quantidade_utilizada' => $consumo->quantidade_utilizada,
            'principal' => $consumo->principal,
        ])
            ->sortByDesc('data_fabricacao')
            ->values();

        $consumido = round($consumos->sum(fn ($c) => (float) $c->quantidade_utilizada), 4);
        $recebido = $recebimento->quantidade_recebida === null
            ? null
            : (float) $recebimento->quantidade_recebida;

        return [
            'materia_prima' => [
                'id' => $recebimento->materiaPrima->id,
                'nome' => $recebimento->materiaPrima->nome,
                'unidade_medida' => $recebimento->materiaPrima->unidade_medida,
            ],
            'recebimento_id' => $recebimento->id,
            'lote_mp' => $recebimento->numero_lote,
            'fornecedores' => collect([$recebimento->fornecedor])->filter()
                ->map(fn ($f) => [
                    'id' => $f->id,
                    'nome' => $f->nome,
                    'documento' => $f->documento,
                    'contato' => $f->contato,
                ])->values(),
            'procedencias' => collect([$recebimento->procedencia]),
            'resumo' => [
                'lotes_afetados' => $lotesAfetados->count(),
                'quantidade_recebida' => $recebido,
                'quantidade_total_consumida' => $consumido,

                'saldo_em_estoque' => $recebido === null ? null : round($recebido - $consumido, 4),
                'volume_total_produzido' => round(
                    $consumos->sum(fn ($c) => (float) $c->lote->quantidade_produzida),
                    4
                ),
            ],
            'lotes' => $lotesAfetados,
        ];
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return LengthAwarePaginator<int, LoteMateriaPrima>
     */
    public function busca(array $filtros, int $porPagina): LengthAwarePaginator
    {
        return LoteMateriaPrima::query()
            ->whereHas('lote')
            ->with(['lote.produto', 'materiaPrima', 'recebimento.fornecedor'])
            ->when(
                filled($filtros['lote_mp'] ?? null),
                fn (Builder $q) => $q->whereHas(
                    'recebimento',
                    fn (Builder $r) => $r->where('numero_lote', 'ilike', '%'.$filtros['lote_mp'].'%'),
                ),
            )
            ->when(
                filled($filtros['procedencia'] ?? null),
                fn (Builder $q) => $q->whereHas(
                    'recebimento',
                    fn (Builder $r) => $r->where('procedencia', 'ilike', '%'.$filtros['procedencia'].'%'),
                ),
            )
            ->when(
                filled($filtros['fornecedor_id'] ?? null),
                fn (Builder $q) => $q->whereHas(
                    'recebimento',
                    fn (Builder $r) => $r->where('fornecedor_id', $filtros['fornecedor_id']),
                ),
            )
            ->when(
                filled($filtros['materia_prima_id'] ?? null),
                fn (Builder $q) => $q->where('materia_prima_id', $filtros['materia_prima_id']),
            )
            ->when(
                filled($filtros['data_inicio'] ?? null),
                fn (Builder $q) => $q->whereHas(
                    'lote',
                    fn (Builder $l) => $l->whereDate('data_fabricacao', '>=', $filtros['data_inicio']),
                ),
            )
            ->when(
                filled($filtros['data_fim'] ?? null),
                fn (Builder $q) => $q->whereHas(
                    'lote',
                    fn (Builder $l) => $l->whereDate('data_fabricacao', '<=', $filtros['data_fim']),
                ),
            )
            ->orderByDesc('id')
            ->paginate($porPagina)
            ->withQueryString();
    }

    /**
     * @param  array<int, int>  $recebimentoIds
     * @return array<int, int>
     */
    private function lotesPorRecebimento(array $recebimentoIds): array
    {
        if ($recebimentoIds === []) {
            return [];
        }

        return LoteMateriaPrima::query()
            ->selectRaw('recebimento_id, count(distinct lote_id) as total')
            ->whereIn('recebimento_id', $recebimentoIds)

            ->whereHas('lote')
            ->groupBy('recebimento_id')
            ->pluck('total', 'recebimento_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    private function outrosLotesAlcancados(Lote $lote): int
    {
        $recebimentos = $lote->materiasPrimas->pluck('recebimento_id')->filter();

        if ($recebimentos->isEmpty()) {
            return 0;
        }

        return LoteMateriaPrima::query()
            ->whereHas('lote')
            ->where('lote_id', '!=', $lote->id)
            ->whereIn('recebimento_id', $recebimentos)
            ->distinct()
            ->count('lote_id');
    }
}
