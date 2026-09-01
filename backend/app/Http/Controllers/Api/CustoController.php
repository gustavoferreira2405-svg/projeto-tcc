<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoteCustoResumoResource;
use App\Models\Lote;
use App\Services\CustoService;
use App\Support\Decimal;
use App\Support\FiltroDeLotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Modulo derivado, 100% de leitura.
 *
 * Nao existe lancamento de custo aqui: os valores vem de lote_materias_primas
 * e lote_custos, gravados junto com o lote. Uma tela de "lancar custo" separada
 * quebraria a regra de entrada unica.
 */
class CustoController extends Controller
{
    public function __construct(private readonly CustoService $custos) {}

    /** Composicao do custo de um lote especifico. */
    public function doLote(Lote $lote): JsonResponse
    {
        $this->authorize('view', $lote);

        $lote->load(['produto', 'materiasPrimas.materiaPrima', 'materiasPrimas.recebimento', 'custos']);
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
                // De onde vem cada real do custo de materia-prima
                'materias_primas' => $lote->materiasPrimas->map(fn ($mp) => [
                    'nome' => $mp->materiaPrima->nome,
                    'lote_mp' => $mp->recebimento->numero_lote,
                    'quantidade_utilizada' => $mp->quantidade_utilizada,
                    'unidade_medida' => $mp->materiaPrima->unidade_medida,
                    'custo_unitario' => $mp->custo_unitario,
                    'custo_total' => $mp->custo_total,
                ]),
                'outros_custos' => $lote->custos->map(fn ($c) => [
                    'tipo' => $c->tipo->value,
                    'tipo_rotulo' => $c->tipo->rotulo(),
                    'descricao' => $c->descricao,
                    'valor' => $c->valor,
                ]),
                'custos_calculados' => [
                    'custo_materia_prima' => Decimal::dinheiro($custos['custo_materia_prima']),
                    'custo_por_tipo' => Decimal::mapaDeDinheiro($custos['custo_por_tipo']),
                    'custo_outros' => Decimal::dinheiro($custos['custo_outros']),
                    'custo_total' => Decimal::dinheiro($custos['custo_total']),
                    'custo_unitario' => Decimal::custoUnitario($custos['custo_unitario']),
                ],
            ],
        ]);
    }

    /**
     * Comparativo de custos no periodo.
     *
     * A listagem e paginada, mas o resumo e o agrupamento por produto cobrem o
     * periodo INTEIRO — somar apenas a pagina exibida daria um total que muda
     * conforme o gestor navega.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'produto_id' => ['nullable', 'integer', 'exists:produtos,id'],
        ]);

        $filtro = FiltroDeLotes::de($parametros);
        $resumo = $this->custos->resumoDoPeriodo($filtro);

        return LoteCustoResumoResource::collection(
            $this->custos->comparativo($filtro, $this->porPagina($request))
        )->additional([
            'resumo' => [
                'quantidade_lotes' => $resumo['quantidade_lotes'],
                'volume_produzido' => Decimal::quantidade($resumo['volume_produzido']),
                'custo_materia_prima' => Decimal::dinheiro($resumo['custo_materia_prima']),
                'custo_por_tipo' => Decimal::mapaDeDinheiro($resumo['custo_por_tipo']),
                'custo_outros' => Decimal::dinheiro($resumo['custo_outros']),
                'custo_total' => Decimal::dinheiro($resumo['custo_total']),
                'custo_unitario_medio' => Decimal::custoUnitario($resumo['custo_unitario_medio']),
            ],
            'por_produto' => array_map(
                fn (array $linha) => [
                    ...$linha,
                    'volume_produzido' => Decimal::quantidade($linha['volume_produzido']),
                    'custo_materia_prima' => Decimal::dinheiro($linha['custo_materia_prima']),
                    'custo_outros' => Decimal::dinheiro($linha['custo_outros']),
                    'custo_total' => Decimal::dinheiro($linha['custo_total']),
                    'custo_unitario_medio' => Decimal::custoUnitario($linha['custo_unitario_medio']),
                ],
                $this->custos->porProduto($filtro),
            ),
            'filtros' => $filtro->comoArray(),
        ]);
    }
}
