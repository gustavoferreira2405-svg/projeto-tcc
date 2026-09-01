<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reconstitui o percurso do produto nos dois sentidos, sem nenhum dado extra:
 * tudo vem do recebimento e do consumo registrado no lote de producao.
 *
 * MONTANTE  lote de producao -> recebimento -> fornecedor e procedencia
 * JUSANTE   recebimento -> todos os lotes de producao que o consumiram
 *
 * Desde que o lote de materia-prima virou entidade (Recebimento), a origem e
 * gravada uma vez so. Antes ela era repetida em cada linha de consumo, e duas
 * linhas da mesma entrega podiam divergir — a consulta tinha de agrupar por
 * (materia_prima_id, lote_mp) para reconstituir o que agora e uma chave.
 *
 * O sistema nao acompanha venda nem expedicao (fora de escopo), entao "jusante"
 * termina no lote de producao. E ate onde a informacao registrada alcanca.
 */
class RastreabilidadeService
{
    /**
     * Percurso a montante de um lote de producao.
     *
     * Para cada materia-prima consumida, informa quantos OUTROS lotes usaram o
     * mesmo recebimento. E o gancho do recall: partindo de um produto com
     * problema, mostra de imediato o tamanho do estrago.
     *
     * @return array<string, mixed>
     */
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
                // Menos o proprio lote consultado.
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

    /**
     * Percurso a jusante: de um recebimento ate todos os lotes de producao que
     * o consumiram. E a consulta de recall.
     *
     * @return array<string, mixed>
     */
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
                // Quanto daquela entrega ainda esta na fabrica: num recall, e o
                // que da para reter antes de virar produto.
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
     * Busca livre pelas linhas de consumo. Serve para achar o ponto de partida
     * quando o gestor so tem um pedaco da informacao — o numero que veio na
     * nota, o nome da fazenda ou o fornecedor.
     *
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
     * Quantos lotes de producao distintos usaram cada recebimento.
     *
     * Uma consulta agrupada para todos de uma vez: uma contagem por linha
     * geraria N+1 justamente na tela que precisa responder rapido.
     *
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
            // whereHas garante que lotes excluidos (soft delete) nao contem
            ->whereHas('lote')
            ->groupBy('recebimento_id')
            ->pluck('total', 'recebimento_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /** Lotes distintos que compartilham alguma origem com este, sem contar ele. */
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
