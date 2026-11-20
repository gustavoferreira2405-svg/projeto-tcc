<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoteCustoResumoResource;
use App\Models\Lote;
use App\Models\Produto;
use App\Services\CustoService;
use App\Support\Decimal;
use App\Support\FiltroDeLotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustoController extends Controller
{
    public function __construct(private readonly CustoService $custos) {}

    public function doLote(Lote $lote): JsonResponse
    {
        $this->authorize('view', $lote);

        $lote->load(['produto', 'materiasPrimas.materiaPrima', 'materiasPrimas.recebimento']);
        $custos = $this->custos->paraLote($lote);

        return response()->json([
            'data' => [
                'lote' => [
                    'id' => $lote->id,
                    'codigo_lote' => $lote->codigo_lote,
                    'produto' => ['id' => $lote->produto->id, 'nome' => $lote->produto->nome],
                    'data_fabricacao' => $lote->data_fabricacao?->toDateString(),
                    'quantidade_produzida' => $lote->quantidade_produzida,
                    'unidade_medida' => $lote->unidade_medida,
                ],

                'materias_primas' => $lote->materiasPrimas->map(fn ($mp) => [
                    'nome' => $mp->materiaPrima->nome,
                    'lote_mp' => $mp->recebimento->numero_lote,
                    'quantidade_utilizada' => $mp->quantidade_utilizada,
                    'unidade_medida' => $mp->materiaPrima->unidade_medida,
                    'custo_unitario' => $mp->custo_unitario,
                    'custo_total' => $mp->custo_total,
                ]),
                'custos_calculados' => [
                    'custo_materia_prima' => Decimal::dinheiro($custos['custo_materia_prima']),
                    'custo_unitario' => Decimal::custoUnitario($custos['custo_unitario']),
                ],
            ],
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            ...FiltroDeLotes::regrasDoProduto(),
        ], FiltroDeLotes::MENSAGENS);

        $filtro = FiltroDeLotes::de($parametros);
        $resumo = $this->custos->resumoDoPeriodo($filtro);

        return LoteCustoResumoResource::collection(
            $this->custos->comparativo($filtro, $this->porPagina($request))
        )->additional([
            'resumo' => [
                'quantidade_lotes' => $resumo['quantidade_lotes'],
                'volume_produzido' => Decimal::quantidade($resumo['volume_produzido']),
                'custo_materia_prima' => Decimal::dinheiro($resumo['custo_materia_prima']),
                'custo_unitario_medio' => Decimal::custoUnitario($resumo['custo_unitario_medio']),
            ],
            'por_produto' => array_map(
                fn (array $linha) => [
                    ...$linha,
                    'volume_produzido' => Decimal::quantidade($linha['volume_produzido']),
                    'custo_materia_prima' => Decimal::dinheiro($linha['custo_materia_prima']),
                    'custo_unitario_medio' => Decimal::custoUnitario($linha['custo_unitario_medio']),
                ],
                $this->custos->porProduto($filtro),
            ),
            'destaques' => [
                'em_uso' => Produto::query()->emDestaque()->count(),
                'limite' => (int) config('painel.lugares'),
            ],
            'filtros' => $filtro->comoArray(),
        ]);
    }
}
