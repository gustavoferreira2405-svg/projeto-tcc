<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Reconstitui o percurso do produto nos dois sentidos, sem nenhum dado extra:
 * tudo vem do que foi registrado em lote_materias_primas no momento do lote.
 *
 * MONTANTE  lote de producao -> materia-prima -> lote de origem -> fornecedor
 * JUSANTE   lote de materia-prima -> todos os lotes de producao que o usaram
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
     * mesmo lote de origem. E o gancho do recall: partindo de um produto com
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
            'materiasPrimas.fornecedor',
        ]);

        $alcance = $this->lotesPorOrigem($lote->materiasPrimas);

        $origens = $lote->materiasPrimas->map(function (LoteMateriaPrima $linha) use ($alcance) {
            $chave = $this->chaveDeOrigem($linha->materia_prima_id, $linha->lote_mp);

            return [
                'id' => $linha->id,
                'materia_prima' => [
                    'id' => $linha->materiaPrima->id,
                    'nome' => $linha->materiaPrima->nome,
                    'unidade_medida' => $linha->materiaPrima->unidade_medida,
                ],
                'lote_mp' => $linha->lote_mp,
                'procedencia' => $linha->procedencia,
                'principal' => $linha->principal,
                'quantidade_utilizada' => $linha->quantidade_utilizada,
                'fornecedor' => $linha->fornecedor ? [
                    'id' => $linha->fornecedor->id,
                    'nome' => $linha->fornecedor->nome,
                    'documento' => $linha->fornecedor->documento,
                    'contato' => $linha->fornecedor->contato,
                ] : null,
                // Menos o proprio lote consultado.
                'outros_lotes_afetados' => max(($alcance[$chave] ?? 1) - 1, 0),
            ];
        })->values();

        return [
            'lote' => $lote,
            'origens' => $origens,
            'resumo' => [
                'total_materias_primas' => $origens->count(),
                'fornecedores_envolvidos' => $lote->materiasPrimas
                    ->pluck('fornecedor_id')->filter()->unique()->count(),
                'outros_lotes_alcancados' => $this->outrosLotesAlcancados($lote),
            ],
        ];
    }

    /**
     * Percurso a jusante: de um lote de materia-prima ate todos os lotes de
     * producao que o consumiram. E a consulta de recall.
     *
     * @return array<string, mixed>
     */
    public function jusante(MateriaPrima $materiaPrima, string $loteMp): array
    {
        $consumos = LoteMateriaPrima::query()
            ->where('materia_prima_id', $materiaPrima->id)
            ->where('lote_mp', $loteMp)
            ->whereHas('lote')
            ->with(['lote.produto', 'lote.usuario', 'fornecedor'])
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

        return [
            'materia_prima' => [
                'id' => $materiaPrima->id,
                'nome' => $materiaPrima->nome,
                'unidade_medida' => $materiaPrima->unidade_medida,
            ],
            'lote_mp' => $loteMp,
            // Um mesmo lote de MP pode ter chegado por mais de um fornecedor
            // se o operador registrou assim; a consulta nao esconde isso.
            'fornecedores' => $consumos->pluck('fornecedor')->filter()->unique('id')
                ->map(fn ($f) => [
                    'id' => $f->id,
                    'nome' => $f->nome,
                    'documento' => $f->documento,
                    'contato' => $f->contato,
                ])->values(),
            'procedencias' => $consumos->pluck('procedencia')->unique()->values(),
            'resumo' => [
                'lotes_afetados' => $lotesAfetados->count(),
                'quantidade_total_consumida' => round(
                    $consumos->sum(fn ($c) => (float) $c->quantidade_utilizada),
                    4
                ),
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
            ->with(['lote.produto', 'materiaPrima', 'fornecedor'])
            ->when(
                filled($filtros['lote_mp'] ?? null),
                fn (Builder $q) => $q->where('lote_mp', 'ilike', '%'.$filtros['lote_mp'].'%'),
            )
            ->when(
                filled($filtros['procedencia'] ?? null),
                fn (Builder $q) => $q->where('procedencia', 'ilike', '%'.$filtros['procedencia'].'%'),
            )
            ->when(
                filled($filtros['fornecedor_id'] ?? null),
                fn (Builder $q) => $q->where('fornecedor_id', $filtros['fornecedor_id']),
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
     * Quantos lotes de producao usaram cada par (materia-prima, lote de origem).
     *
     * Uma consulta agrupada para todas as linhas de uma vez: fazer uma contagem
     * por linha geraria N+1 justamente na tela que precisa responder rapido.
     *
     * @param  Collection<int, LoteMateriaPrima>  $linhas
     * @return array<string, int>
     */
    private function lotesPorOrigem(Collection $linhas): array
    {
        if ($linhas->isEmpty()) {
            return [];
        }

        $contagens = LoteMateriaPrima::query()
            ->selectRaw('materia_prima_id, lote_mp, count(distinct lote_id) as total')
            ->whereIn('materia_prima_id', $linhas->pluck('materia_prima_id')->unique())
            ->whereIn('lote_mp', $linhas->pluck('lote_mp')->unique())
            // whereHas garante que lotes excluidos (soft delete) nao contem
            ->whereHas('lote')
            ->groupBy('materia_prima_id', 'lote_mp')
            ->get();

        $mapa = [];

        foreach ($contagens as $contagem) {
            $mapa[$this->chaveDeOrigem($contagem->materia_prima_id, $contagem->lote_mp)] = (int) $contagem->total;
        }

        return $mapa;
    }

    /** Lotes distintos que compartilham alguma origem com este, sem contar ele. */
    private function outrosLotesAlcancados(Lote $lote): int
    {
        if ($lote->materiasPrimas->isEmpty()) {
            return 0;
        }

        return LoteMateriaPrima::query()
            ->whereHas('lote')
            ->where('lote_id', '!=', $lote->id)
            ->where(function (Builder $query) use ($lote) {
                foreach ($lote->materiasPrimas as $linha) {
                    $query->orWhere(fn (Builder $par) => $par
                        ->where('materia_prima_id', $linha->materia_prima_id)
                        ->where('lote_mp', $linha->lote_mp));
                }
            })
            ->distinct()
            ->count('lote_id');
    }

    private function chaveDeOrigem(int $materiaPrimaId, string $loteMp): string
    {
        return $materiaPrimaId.'|'.$loteMp;
    }
}
