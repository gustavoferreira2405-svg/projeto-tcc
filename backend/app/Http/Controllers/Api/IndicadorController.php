<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Services\IndicadorService;
use App\Support\Decimal;
use App\Support\FiltroDeLotes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Painel gerencial. Modulo derivado, 100% de leitura.
 *
 * Os seis indicadores sao calculados a partir dos lotes registrados, a cada
 * consulta. Nao existe tabela de indicadores nem tela de lancamento: a regra
 * de ouro do projeto e justamente que este painel nao pede dado nenhum.
 */
class IndicadorController extends Controller
{
    public function __construct(private readonly IndicadorService $indicadores) {}

    /** Os seis cartoes-sintese do periodo. */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $filtro = FiltroDeLotes::de($this->validarFiltros($request));
        $resumo = $this->indicadores->resumo($filtro);

        return response()->json([
            'data' => $this->serializar($resumo) + [
                'unidade_medida' => $resumo['unidade_medida'],
                // Quando o recorte mistura produtos de unidades diferentes, o
                // volume somado perde significado fisico. A interface avisa.
                'unidades_distintas' => $resumo['unidades_distintas'],
            ],
            'filtros' => $filtro->comoArray(),
        ]);
    }

    /** Serie temporal para o grafico de linha. */
    public function series(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $this->validarFiltros($request, [
            'agrupar_por' => ['nullable', Rule::in(['dia', 'semana', 'mes'])],
        ]);

        $agruparPor = $parametros['agrupar_por'] ?? 'mes';
        $filtro = FiltroDeLotes::de($parametros);

        return response()->json([
            'data' => array_map(
                fn (array $ponto) => ['periodo' => $ponto['periodo']] + $this->serializar($ponto),
                $this->indicadores->series($filtro, $agruparPor),
            ),
            'agrupar_por' => $agruparPor,
            'filtros' => $filtro->comoArray(),
        ]);
    }

    /** Comparativo para o grafico de barras. */
    public function comparativo(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $this->validarFiltros($request, [
            'agrupar_por' => ['nullable', Rule::in(['produto', 'lote', 'materia_prima'])],
        ]);

        $agruparPor = $parametros['agrupar_por'] ?? 'produto';
        $filtro = FiltroDeLotes::de($parametros);

        return response()->json([
            'data' => array_map(
                fn (array $item) => [
                    'id' => $item['id'],
                    'rotulo' => $item['rotulo'],
                    'unidade_medida' => $item['unidade_medida'] ?? null,
                ] + $this->serializar($item),
                $this->indicadores->comparativo($filtro, $agruparPor),
            ),
            'agrupar_por' => $agruparPor,
            'filtros' => $filtro->comoArray(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $regrasExtras
     * @return array<string, mixed>
     */
    private function validarFiltros(Request $request, array $regrasExtras = []): array
    {
        return $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'produto_id' => ['nullable', 'integer', 'exists:produtos,id'],
            'lote_id' => ['nullable', 'integer', 'exists:lotes,id'],
            ...$regrasExtras,
        ]);
    }

    /**
     * Serializa os seis indicadores com as casas decimais de cada grandeza.
     *
     * @param  array<string, mixed>  $valores
     * @return array<string, mixed>
     */
    private function serializar(array $valores): array
    {
        return [
            'quantidade_lotes' => $valores['quantidade_lotes'],
            // 1 · Volume produzido
            'volume_produzido' => Decimal::quantidade($valores['volume_produzido']),
            // 2 · Consumo de materia-prima
            'consumo_materia_prima' => Decimal::quantidade($valores['consumo_materia_prima']),
            'materia_prima_principal' => Decimal::quantidade($valores['materia_prima_principal']),
            // 3 · Rendimento  ·  4 · Desperdicio
            'rendimento_pct' => Decimal::percentual($valores['rendimento_pct']),
            'desperdicio_pct' => Decimal::percentual($valores['desperdicio_pct']),
            // 5 · Custo  ·  6 · Custo unitario
            'custo_materia_prima' => Decimal::dinheiro($valores['custo_materia_prima']),
            'custo_unitario_medio' => Decimal::custoUnitario($valores['custo_unitario_medio']),
        ];
    }
}
