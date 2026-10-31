<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Services\CustoService;
use App\Services\DocumentoPeriodoService;
use App\Services\IndicadorService;
use App\Support\Decimal;
use App\Support\EmpresaAtual;
use App\Support\FiltroDeLotes;
use App\Support\Limites;
use App\Support\PlanilhaCsv;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RelatorioController extends Controller
{
    public function __construct(
        private readonly IndicadorService $indicadores,
        private readonly CustoService $custos,
    ) {}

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
                ['Lote', 'Produto', 'Fabricação', 'Validade', 'Produzido', 'Unidade',
                    'Consumo total de MP', 'MP principal', 'Rendimento (%)', 'Desperdício (%)'],
                $linhas->map(fn (array $l) => array_values($l)),
            );
        }

        return response()->json([
            'data' => $linhas,
            'resumo' => $this->resumoDeIndicadores($filtro),
            'filtros' => $filtro->comoArray(),
        ]);
    }

    public function custos(Request $request): JsonResponse|StreamedResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $this->validar($request);
        $filtro = FiltroDeLotes::de($parametros);

        $linhas = $filtro->consulta()
            ->with('produto')
            ->withSum('materiasPrimas as custo_mp', 'custo_total')
            ->orderBy('data_fabricacao')
            ->orderBy('id')
            ->get()
            ->map(function (Lote $lote) {
                $custoMateriaPrima = round((float) ($lote->custo_mp ?? 0), 2);
                $produzido = (float) $lote->quantidade_produzida;

                return [
                    'codigo_lote' => $lote->codigo_lote,
                    'produto' => $lote->produto->nome,
                    'data_fabricacao' => $lote->data_fabricacao?->format('d/m/Y'),
                    'quantidade_produzida' => Decimal::quantidade($produzido),
                    'unidade_medida' => $lote->unidade_medida,
                    'custo_materia_prima' => Decimal::dinheiro($custoMateriaPrima),
                    'custo_unitario' => $produzido > 0
                        ? Decimal::custoUnitario($custoMateriaPrima / $produzido)
                        : null,
                ];
            });

        if (($parametros['formato'] ?? 'json') === 'csv') {
            return PlanilhaCsv::baixar(
                $this->nomeArquivo('custos', $filtro),
                ['Lote', 'Produto', 'Fabricação', 'Produzido', 'Unidade',
                    'Custo de matéria-prima', 'Custo MP por unidade'],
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
                'custo_unitario_medio' => Decimal::custoUnitario($resumo['custo_unitario_medio']),
            ],
            'filtros' => $filtro->comoArray(),
        ]);
    }

    public function pdfDoPeriodo(Request $request, DocumentoPeriodoService $documento): Response
    {
        $this->authorize('viewAny', Lote::class);

        $filtro = FiltroDeLotes::de($this->validar($request));

        return response($documento->pdf($filtro, $request->user()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->nomeArquivo('resumo-da-producao', $filtro, 'pdf').'"',
            'Cache-Control' => 'no-store, private',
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
            'produto_id' => ['nullable', 'integer', EmpresaAtual::existe('produtos')],
            'formato' => ['nullable', Rule::in(['json', 'csv'])],
        ]);
    }

    private function nomeArquivo(string $tipo, FiltroDeLotes $filtro, string $extensao = 'csv'): string
    {
        $filtros = $filtro->comoArray();
        $inicio = isset($filtros['data_inicio'])
            ? Carbon::parse($filtros['data_inicio'])->format('Ymd')
            : 'inicio';
        $fim = isset($filtros['data_fim'])
            ? Carbon::parse($filtros['data_fim'])->format('Ymd')
            : Limites::hoje()->format('Ymd');

        return $extensao === 'csv'
            ? "relatorio-{$tipo}-{$inicio}-a-{$fim}.csv"
            : "{$tipo}-{$inicio}-a-{$fim}.{$extensao}";
    }
}
