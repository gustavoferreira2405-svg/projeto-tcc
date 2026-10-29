<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use App\Support\Decimal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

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
                'recebimento_codigo' => $recebimento->codigo,
                'materia_prima' => [
                    'id' => $linha->materiaPrima->id,
                    'nome' => $linha->materiaPrima->nome,
                    'unidade_medida' => $linha->materiaPrima->unidade_medida,
                ],
                'lote_mp' => $recebimento->numero_lote,
                'procedencia' => $recebimento->procedencia,
                'documento_fiscal' => $recebimento->documento_fiscal,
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

        $lote->loadMissing('itensExpedidos.expedicao.cliente');

        $destinos = $lote->itensExpedidos
            ->map(fn (ExpedicaoItem $item) => [
                'expedicao_id' => $item->expedicao->id,
                'data_expedicao' => $item->expedicao->data_expedicao?->toDateString(),
                'documento_fiscal' => $item->expedicao->documento_fiscal,
                'quantidade' => Decimal::quantidade((float) $item->quantidade),
                'cliente' => $this->dadosDoCliente($item->expedicao->cliente),
            ])
            ->sortBy('data_expedicao')
            ->values();

        $expedido = round($lote->itensExpedidos->sum(fn (ExpedicaoItem $i) => (float) $i->quantidade), 4);

        return [
            'lote' => $lote,
            'origens' => $origens,
            'destinos' => $destinos,
            'resumo' => [
                'total_materias_primas' => $origens->count(),
                'fornecedores_envolvidos' => $lote->materiasPrimas
                    ->pluck('recebimento.fornecedor_id')->filter()->unique()->count(),
                'outros_lotes_alcancados' => $this->outrosLotesAlcancados($lote),
                'clientes_atendidos' => $destinos->pluck('cliente.id')->unique()->count(),
                'quantidade_expedida' => Decimal::quantidade($expedido),
                'saldo_produto' => Decimal::quantidade(round((float) $lote->quantidade_produzida - $expedido, 4)),
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function cliente(Cliente $cliente): array
    {
        $itens = ExpedicaoItem::query()
            ->whereHas('expedicao', fn (Builder $q) => $q->where('cliente_id', $cliente->id))
            ->whereHas('lote')
            ->with(['expedicao', 'lote.produto'])
            ->get();

        $entregas = $itens
            ->map(fn (ExpedicaoItem $item) => [
                'expedicao_id' => $item->expedicao->id,
                'data_expedicao' => $item->expedicao->data_expedicao?->toDateString(),
                'documento_fiscal' => $item->expedicao->documento_fiscal,
                'quantidade' => Decimal::quantidade((float) $item->quantidade),
                'lote' => [
                    'id' => $item->lote->id,
                    'codigo_lote' => $item->lote->codigo_lote,
                    'produto' => $item->lote->produto->nome,
                    'unidade_medida' => $item->lote->unidade_medida,
                    'data_fabricacao' => $item->lote->data_fabricacao?->toDateString(),
                    'data_validade' => $item->lote->data_validade?->toDateString(),
                ],
            ])
            ->sortByDesc('data_expedicao')
            ->values();

        $datas = $entregas->pluck('data_expedicao')->filter()->sort()->values();

        return [
            'cliente' => $this->dadosDoCliente($cliente),
            'entregas' => $entregas,
            'resumo' => [
                'expedicoes' => $entregas->pluck('expedicao_id')->unique()->count(),
                'lotes_recebidos' => $entregas->pluck('lote.id')->unique()->count(),
                'produtos' => $entregas->pluck('lote.produto')->unique()->values(),
                'primeira_entrega' => $datas->first(),
                'ultima_entrega' => $datas->last(),
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    private function dadosDoCliente(?Cliente $cliente): ?array
    {
        if ($cliente === null) {
            return null;
        }

        return [
            'id' => $cliente->id,
            'nome' => $cliente->nome,
            'documento' => $cliente->documento,
            'localidade' => $cliente->localidade(),
            'contato' => $cliente->contato,
        ];
    }

    /**
     * @param  array<int, int>  $loteIds
     * @return Collection<int, Collection<int, array<string, mixed>>>
     */
    private function destinosPorLote(array $loteIds): Collection
    {
        if ($loteIds === []) {
            return collect();
        }

        return ExpedicaoItem::query()
            ->whereIn('lote_id', $loteIds)
            ->whereHas('expedicao')
            ->with('expedicao.cliente')
            ->get()
            ->groupBy('lote_id')
            ->map(fn (Collection $itens) => $itens->map(fn (ExpedicaoItem $item) => [
                'expedicao_id' => $item->expedicao->id,
                'data_expedicao' => $item->expedicao->data_expedicao?->toDateString(),
                'documento_fiscal' => $item->expedicao->documento_fiscal,
                'quantidade' => Decimal::quantidade((float) $item->quantidade),
                'cliente' => $this->dadosDoCliente($item->expedicao->cliente),
            ])->sortBy('data_expedicao')->values());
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

        $destinos = $this->destinosPorLote($consumos->pluck('lote.id')->unique()->values()->all());
        $codigos = $consumos->mapWithKeys(fn (LoteMateriaPrima $c) => [$c->lote->id => $c->lote->codigo_lote]);

        $clientesAtingidos = $destinos
            ->flatMap(fn (Collection $entregas, int $loteId) => $entregas->map(
                fn (array $entrega) => [...$entrega, 'codigo_lote' => $codigos[$loteId] ?? null]
            ))
            ->groupBy(fn (array $entrega) => $entrega['cliente']['id'])
            ->map(fn (Collection $entregas) => [
                'cliente' => $entregas->first()['cliente'],
                'lotes' => $entregas->pluck('codigo_lote')->unique()->values(),
                'entregas' => $entregas->count(),
                'ultima_entrega' => $entregas->max('data_expedicao'),
            ])
            ->sortBy(fn (array $linha) => $linha['cliente']['nome'])
            ->values();

        $lotesAfetados = $consumos->map(fn (LoteMateriaPrima $consumo) => [
            'destinos' => $destinos->get($consumo->lote->id, collect())->all(),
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
            'recebimento_codigo' => $recebimento->codigo,
            'lote_mp' => $recebimento->numero_lote,
            'documento_fiscal' => $recebimento->documento_fiscal,
            'data_recebimento' => $recebimento->data_recebimento?->toDateString(),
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
                'clientes_atingidos' => $clientesAtingidos->count(),
            ],
            'lotes' => $lotesAfetados,
            'clientes' => $clientesAtingidos,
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
