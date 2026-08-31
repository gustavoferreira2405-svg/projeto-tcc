<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Services\CustoService;
use App\Services\IndicadorService;
use App\Support\Decimal;
use App\Support\FiltroDeLotes;
use App\Support\PlanilhaCsv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Relatorios gerenciais. Somente leitura, derivados dos mesmos services do
 * painel — nao ha um segundo caminho de calculo que pudesse divergir dele.
 */
class RelatorioController extends Controller
{
    public function __construct(
        private readonly IndicadorService $indicadores,
        private readonly CustoService $custos,
    ) {}

    /** Relatorio de producao: volume, consumo e rendimento lote a lote. */
    public function producao(Request $request): JsonResponse|StreamedResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $this->validar($request);
        $filtro = FiltroDeLotes::de($parametros);

        $linhas = $filtro->consulta()
            ->with('produto')
            ->withSum('materiasPrimas as consumo_mp', 'quantidade_utilizada')
            ->withSum('materiasPrimasPrincipais as mp_principal', 'quantidade_utilizada')
            ->orderBy('data_fabricacao')
            ->orderBy('id')
            ->get()
            ->map(function (Lote $lote) {
                $produzido = (float) $lote->quantidade_produzida;
                $principal = (float) ($lote->mp_principal ?? 0);
                $indicadores = $this->indicadores->rendimentoEDesperdicio($produzido, $principal);

                return [
                    'codigo_lote' => $lote->codigo_lote,
                    'produto' => $lote->produto->nome,
                    'data_fabricacao' => $lote->data_fabricacao?->format('d/m/Y'),
                    'data_validade' => $lote->data_validade?->format('d/m/Y'),
                    'quantidade_produzida' => Decimal::quantidade($produzido),
                    'unidade_medida' => $lote->unidade_medida,
                    'consumo_materia_prima' => Decimal::quantidade($lote->consumo_mp ?? 0),
                    'materia_prima_principal' => Decimal::quantidade($principal),
                    'rendimento_pct' => Decimal::percentual($indicadores['rendimento_pct']),
                    'desperdicio_pct' => Decimal::percentual($indicadores['desperdicio_pct']),
                ];
            });

        if (($parametros['formato'] ?? 'json') === 'csv') {
            return PlanilhaCsv::baixar(
                $this->nomeArquivo('producao', $filtro),
                ['Lote', 'Produto', 'Fabricacao', 'Validade', 'Produzido', 'Unidade',
                    'Consumo total de MP', 'MP principal', 'Rendimento (%)', 'Desperdicio (%)'],
                $linhas->map(fn (array $l) => array_values($l)),
            );
        }

        return response()->json([
            'data' => $linhas,
            'resumo' => $this->resumoDeIndicadores($filtro),
            'filtros' => $filtro->comoArray(),
        ]);
    }

    /** Relatorio de custos: composicao e custo unitario lote a lote. */
    public function custos(Request $request): JsonResponse|StreamedResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $this->validar($request);
        $filtro = FiltroDeLotes::de($parametros);

        $linhas = $filtro->consulta()
            ->with('produto')
            ->withSum('materiasPrimas as custo_mp', 'custo_total')
            ->withSum('custos as custo_outros', 'valor')
            ->orderBy('data_fabricacao')
            ->orderBy('id')
            ->get()
            ->map(function (Lote $lote) {
                $custoMateriaPrima = round((float) ($lote->custo_mp ?? 0), 2);
                $custoOutros = round((float) ($lote->custo_outros ?? 0), 2);
                $custoTotal = round($custoMateriaPrima + $custoOutros, 2);
                $produzido = (float) $lote->quantidade_produzida;

                return [
                    'codigo_lote' => $lote->codigo_lote,
                    'produto' => $lote->produto->nome,
                    'data_fabricacao' => $lote->data_fabricacao?->format('d/m/Y'),
                    'quantidade_produzida' => Decimal::quantidade($produzido),
                    'unidade_medida' => $lote->unidade_medida,
                    'custo_materia_prima' => Decimal::dinheiro($custoMateriaPrima),
                    'custo_outros' => Decimal::dinheiro($custoOutros),
                    'custo_total' => Decimal::dinheiro($custoTotal),
                    'custo_unitario' => $produzido > 0
                        ? Decimal::custoUnitario($custoTotal / $produzido)
                        : null,
                ];
            });

        if (($parametros['formato'] ?? 'json') === 'csv') {
            return PlanilhaCsv::baixar(
                $this->nomeArquivo('custos', $filtro),
                ['Lote', 'Produto', 'Fabricacao', 'Produzido', 'Unidade',
                    'Custo materia-prima', 'Outros custos', 'Custo total', 'Custo unitario'],
                $linhas->map(fn (array $l) => array_values($l)),
            );
        }

        $resumo = $this->custos->resumoDoPeriodo($filtro);

        return response()->json([
            'data' => $linhas,
            'resumo' => [
                'quantidade_lotes' => $resumo['quantidade_lotes'],
                'volume_produzido' => Decimal::quantidade($resumo['volume_produzido']),
                'custo_materia_prima' => Decimal::dinheiro($resumo['custo_materia_prima']),
                'custo_outros' => Decimal::dinheiro($resumo['custo_outros']),
                'custo_total' => Decimal::dinheiro($resumo['custo_total']),
                'custo_unitario_medio' => Decimal::custoUnitario($resumo['custo_unitario_medio']),
            ],
            'filtros' => $filtro->comoArray(),
        ]);
    }

    /** @return array<string, mixed> */
    private function resumoDeIndicadores(FiltroDeLotes $filtro): array
    {
        $resumo = $this->indicadores->resumo($filtro);

        return [
            'quantidade_lotes' => $resumo['quantidade_lotes'],
            'volume_produzido' => Decimal::quantidade($resumo['volume_produzido']),
            'consumo_materia_prima' => Decimal::quantidade($resumo['consumo_materia_prima']),
            'rendimento_pct' => Decimal::percentual($resumo['rendimento_pct']),
            'desperdicio_pct' => Decimal::percentual($resumo['desperdicio_pct']),
            'unidade_medida' => $resumo['unidade_medida'],
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
            'produto_id' => ['nullable', 'integer', 'exists:produtos,id'],
            'formato' => ['nullable', Rule::in(['json', 'csv'])],
        ]);
    }

    private function nomeArquivo(string $tipo, FiltroDeLotes $filtro): string
    {
        $filtros = $filtro->comoArray();
        $inicio = isset($filtros['data_inicio'])
            ? Carbon::parse($filtros['data_inicio'])->format('Ymd')
            : 'inicio';
        $fim = isset($filtros['data_fim'])
            ? Carbon::parse($filtros['data_fim'])->format('Ymd')
            : Carbon::today()->format('Ymd');

        return "relatorio-{$tipo}-{$inicio}-a-{$fim}.csv";
    }
}
