<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoteMateriaPrimaResource;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Services\RastreabilidadeService;
use App\Support\Decimal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Modulo derivado, 100% de leitura.
 *
 * Nao existe verbo de escrita aqui: a rastreabilidade ja foi registrada no
 * momento do lote, em lote_materias_primas. Estas rotas apenas leem aquilo
 * de dois angulos diferentes.
 */
class RastreabilidadeController extends Controller
{
    public function __construct(private readonly RastreabilidadeService $rastreabilidade) {}

    /**
     * MONTANTE — do produto acabado ate a origem.
     *
     * Resolvido pelo codigo do lote, e nao pelo id: e o numero que esta na
     * embalagem e que o cliente informa ao reclamar.
     */
    public function montante(string $codigoLote): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $lote = Lote::where('codigo_lote', $codigoLote)->firstOrFail();
        $percurso = $this->rastreabilidade->montante($lote);

        return response()->json([
            'data' => [
                'lote' => [
                    'id' => $percurso['lote']->id,
                    'codigo_lote' => $percurso['lote']->codigo_lote,
                    'produto' => [
                        'id' => $percurso['lote']->produto->id,
                        'nome' => $percurso['lote']->produto->nome,
                    ],
                    'quantidade_produzida' => $percurso['lote']->quantidade_produzida,
                    'unidade_medida' => $percurso['lote']->unidade_medida,
                    'data_fabricacao' => $percurso['lote']->data_fabricacao?->toDateString(),
                    'data_validade' => $percurso['lote']->data_validade?->toDateString(),
                    'registrado_por' => $percurso['lote']->usuario?->name,
                ],
                'origens' => $percurso['origens'],
                'resumo' => $percurso['resumo'],
            ],
        ]);
    }

    /**
     * JUSANTE — de um lote de materia-prima ate todos os lotes que o usaram.
     *
     * Recebe o lote de origem por query string, e nao no caminho da URL:
     * numeros de lote reais frequentemente contem barra ("123/2026"), que
     * quebraria o casamento da rota.
     */
    public function jusante(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $dados = $request->validate([
            'materia_prima_id' => ['required', 'integer', 'exists:materias_primas,id'],
            'lote_mp' => ['required', 'string', 'max:60'],
        ]);

        $materiaPrima = MateriaPrima::findOrFail($dados['materia_prima_id']);
        $percurso = $this->rastreabilidade->jusante($materiaPrima, $dados['lote_mp']);

        $percurso['resumo'] = [
            'lotes_afetados' => $percurso['resumo']['lotes_afetados'],
            'quantidade_total_consumida' => Decimal::quantidade($percurso['resumo']['quantidade_total_consumida']),
            'volume_total_produzido' => Decimal::quantidade($percurso['resumo']['volume_total_produzido']),
        ];

        return response()->json(['data' => $percurso]);
    }

    /**
     * Busca livre nas linhas de consumo, para achar o ponto de partida quando
     * o gestor so tem um pedaco da informacao.
     */
    public function busca(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lote::class);

        $filtros = $request->validate([
            'lote_mp' => ['nullable', 'string', 'max:60'],
            'procedencia' => ['nullable', 'string', 'max:200'],
            'fornecedor_id' => ['nullable', 'integer', 'exists:fornecedores,id'],
            'materia_prima_id' => ['nullable', 'integer', 'exists:materias_primas,id'],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
        ]);

        $consumos = $this->rastreabilidade->busca($filtros, $this->porPagina($request));

        return LoteMateriaPrimaResource::collection($consumos);
    }
}
