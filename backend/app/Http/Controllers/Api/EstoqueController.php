<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lote;
use App\Models\Recebimento;
use App\Services\EstoqueService;
use App\Services\ProdutoAcabadoService;
use App\Support\Decimal;
use App\Support\EmpresaAtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EstoqueController extends Controller
{
    public function __construct(private readonly EstoqueService $estoque) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Recebimento::class);

        $filtros = $request->validate([
            'busca' => ['nullable', 'string', 'max:150'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        $linhas = $this->estoque->saldoPorMateriaPrima($filtros);

        return response()->json([
            'data' => array_map($this->formatarLinhaDeMateriaPrima(...), $linhas),
            'resumo' => [
                'materias_primas' => count($linhas),
                'abaixo_do_minimo' => count(array_filter($linhas, fn ($l) => $l['abaixo_do_minimo'])),
                'com_saldo_incompleto' => count(array_filter($linhas, fn ($l) => $l['saldo_incompleto'])),
            ],
        ]);
    }

    public function porLote(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Recebimento::class);

        $parametros = $request->validate([
            'materia_prima_id' => ['nullable', 'integer', EmpresaAtual::existe('materias_primas')],
            'com_saldo' => ['nullable', 'boolean'],
        ]);

        $lotes = $this->estoque->saldoPorLote(
            $parametros['materia_prima_id'] ?? null,
            (bool) ($parametros['com_saldo'] ?? false),
        );

        return response()->json([
            'data' => array_map($this->formatarLinhaDeLote(...), $lotes),
        ]);
    }

    public function alertas(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Recebimento::class);

        $parametros = $request->validate([
            'dias' => ['nullable', 'integer', 'min:1', 'max:'.EstoqueService::DIAS_MAXIMO_DE_ALERTA],
        ]);

        $alertas = $this->estoque->alertas(
            isset($parametros['dias']) ? (int) $parametros['dias'] : null,
        );

        return response()->json([
            'data' => [
                'abaixo_do_minimo' => array_map(
                    $this->formatarLinhaDeMateriaPrima(...),
                    $alertas['abaixo_do_minimo'],
                ),
                'vencendo' => array_map($this->formatarLinhaDeLote(...), $alertas['vencendo']),
                'produto_vencendo' => array_map(
                    fn (array $linha) => [...$linha, 'saldo' => Decimal::quantidade($linha['saldo'])],
                    $alertas['produto_vencendo'],
                ),
                'total' => $alertas['total'],
                'dias_para_alerta_de_validade' => $alertas['dias_para_alerta_de_validade'],
            ],
        ]);
    }

    public function produtos(Request $request, ProdutoAcabadoService $produtoAcabado): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $parametros = $request->validate([
            'produto_id' => ['nullable', 'integer', EmpresaAtual::existe('produtos')],
        ]);

        $hoje = Carbon::today();

        $pagina = $produtoAcabado->lotesComSaldo($parametros['produto_id'] ?? null)
            ->paginate($this->porPagina($request));

        $lotes = $pagina->getCollection()
            ->map(fn (Lote $lote) => [
                'id' => $lote->id,
                'codigo_lote' => $lote->codigo_lote,
                'produto' => ['id' => $lote->produto->id, 'nome' => $lote->produto->nome],
                'unidade_medida' => $lote->unidade_medida,
                'data_fabricacao' => $lote->data_fabricacao?->toDateString(),
                'data_validade' => $lote->data_validade?->toDateString(),
                'dias_para_vencer' => $lote->data_validade
                    ? (int) $hoje->diffInDays($lote->data_validade, false)
                    : null,
                'quantidade_produzida' => Decimal::quantidade((float) $lote->quantidade_produzida),
                'quantidade_expedida' => Decimal::quantidade($lote->quantidadeExpedida()),
                'saldo' => Decimal::quantidade($lote->saldoDeProduto()),
            ]);

        $resumo = array_map(fn (array $linha) => [
            ...$linha,
            'quantidade_produzida' => Decimal::quantidade($linha['quantidade_produzida']),
            'quantidade_expedida' => Decimal::quantidade($linha['quantidade_expedida']),
            'saldo' => Decimal::quantidade($linha['saldo']),
        ], $produtoAcabado->resumoPorProduto());

        return response()->json([
            'data' => $lotes->values(),
            'meta' => [
                'current_page' => $pagina->currentPage(),
                'last_page' => $pagina->lastPage(),
                'per_page' => $pagina->perPage(),
                'total' => $pagina->total(),
            ],
            'resumo' => $resumo,
        ]);
    }

    /**
     * @param  array<string, mixed>  $linha
     * @return array<string, mixed>
     */
    private function formatarLinhaDeMateriaPrima(array $linha): array
    {
        return [
            ...$linha,
            'total_recebido' => Decimal::quantidade($linha['total_recebido']),
            'total_consumido' => Decimal::quantidade($linha['total_consumido']),
            'saldo' => Decimal::quantidade($linha['saldo']),
            'estoque_minimo' => Decimal::quantidade($linha['estoque_minimo']),
        ];
    }

    /**
     * @param  array<string, mixed>  $linha
     * @return array<string, mixed>
     */
    private function formatarLinhaDeLote(array $linha): array
    {
        return [
            ...$linha,
            'quantidade_recebida' => Decimal::quantidade($linha['quantidade_recebida']),
            'quantidade_consumida' => Decimal::quantidade($linha['quantidade_consumida']),
            'saldo' => Decimal::quantidade($linha['saldo']),
        ];
    }
}
