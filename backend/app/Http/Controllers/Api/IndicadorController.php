<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Models\Produto;
use App\Services\IndicadorService;
use App\Support\Decimal;
use App\Support\EmpresaAtual;
use App\Support\FiltroDeLotes;
use App\Support\LugaresDoComparativo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IndicadorController extends Controller
{
    public function __construct(private readonly IndicadorService $indicadores) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $filtro = FiltroDeLotes::de($this->validarFiltros($request));
        $resumo = $this->indicadores->resumo($filtro);

        return response()->json([
            'data' => $this->serializar($resumo) + [
                'unidade_medida' => $resumo['unidade_medida'],

                'unidades_distintas' => $resumo['unidades_distintas'],
            ],
            'destaques' => $this->destaques(),
            'filtros' => $filtro->comoArray(),
        ]);
    }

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

    public function comparativo(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $this->validarFiltros($request, [
            'agrupar_por' => ['nullable', Rule::in(['produto', 'lote', 'materia_prima'])],
            'ordenar_por' => ['nullable', 'string', Rule::in(LugaresDoComparativo::INDICADORES)],
        ]);

        $agruparPor = $parametros['agrupar_por'] ?? 'produto';
        $filtro = FiltroDeLotes::de($parametros);
        $comparativo = $this->indicadores->comparativo(
            $filtro,
            $agruparPor,
            $parametros['ordenar_por'] ?? LugaresDoComparativo::ORDENAR_POR_PADRAO,
        );
        $outros = $comparativo['outros'];

        return response()->json([
            'data' => array_map(
                fn (array $item) => [
                    'id' => $item['id'],
                    'rotulo' => $item['rotulo'],
                    'unidade_medida' => $item['unidade_medida'] ?? null,
                    'destaque' => $item['destaque'] ?? false,
                    'sem_lote_no_periodo' => $item['sem_lote_no_periodo'] ?? false,
                ] + $this->serializar($item),
                $comparativo['itens'],
            ),
            'outros' => $outros === null ? null : [
                'quantidade' => $outros['quantidade'],
                'rotulo' => $outros['rotulo'],
                'unidade_medida' => $outros['unidade_medida'],
                'unidades_misturadas' => $outros['unidades_misturadas'],
                ...$this->serializar($outros),
                'participacao_pct' => array_map(fn ($valor) => Decimal::formatar($valor, 1), $outros['participacao_pct']),
            ],
            'total_itens' => $comparativo['total_itens'],
            'medida' => $comparativo['medida'],
            'unidade_da_medida' => $comparativo['unidade_da_medida'],
            'destacados' => $comparativo['destacados'],
            'ordenar_por' => $comparativo['ordenar_por'],
            'agrupar_por' => $agruparPor,
            'filtros' => $filtro->comoArray(),
        ]);
    }

    /** @return array{em_uso: int, limite: int} */
    private function destaques(): array
    {
        return ['em_uso' => Produto::query()->emDestaque()->count(), 'limite' => (int) config('painel.lugares')];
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
            ...FiltroDeLotes::regrasDoProduto(),
            'lote_id' => ['nullable', 'integer', EmpresaAtual::existe('lotes')],
            ...$regrasExtras,
        ], FiltroDeLotes::MENSAGENS);
    }

    /**
     * @param  array<string, mixed>  $valores
     * @return array<string, mixed>
     */
    private function serializar(array $valores): array
    {
        return [
            'quantidade_lotes' => $valores['quantidade_lotes'],

            'volume_produzido' => Decimal::quantidade($valores['volume_produzido']),

            'consumo_materia_prima' => Decimal::quantidade($valores['consumo_materia_prima']),
            'materia_prima_principal' => Decimal::quantidade($valores['materia_prima_principal']),

            'rendimento_pct' => Decimal::percentual($valores['rendimento_pct']),
            'desperdicio_pct' => Decimal::percentual($valores['desperdicio_pct']),

            'custo_materia_prima' => Decimal::dinheiro($valores['custo_materia_prima']),
            'custo_unitario_medio' => Decimal::custoUnitario($valores['custo_unitario_medio']),
        ];
    }
}
