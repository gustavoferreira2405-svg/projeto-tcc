<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recebimento;
use App\Services\EstoqueService;
use App\Support\Decimal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Modulo derivado, 100% de leitura.
 *
 * Nao existe lancamento de movimentacao de estoque. A entrada e o recebimento
 * ja registrado; a saida e o consumo ja lancado no lote de producao. O saldo e
 * a diferenca entre os dois, calculada a cada consulta — nao um numero mantido
 * em paralelo, que poderia divergir da producao.
 */
class EstoqueController extends Controller
{
    public function __construct(private readonly EstoqueService $estoque) {}

    /** Saldo por materia-prima. */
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

    /** Saldo lote a lote — de qual entrega ainda ha sobra, e qual vence antes. */
    public function porLote(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Recebimento::class);

        $parametros = $request->validate([
            'materia_prima_id' => ['nullable', 'integer', 'exists:materias_primas,id'],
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

    /** O que exige atencao agora: abaixo do minimo ou perto de vencer. */
    public function alertas(): JsonResponse
    {
        $this->authorize('viewAny', Recebimento::class);

        $alertas = $this->estoque->alertas();

        return response()->json([
            'data' => [
                'abaixo_do_minimo' => array_map(
                    $this->formatarLinhaDeMateriaPrima(...),
                    $alertas['abaixo_do_minimo'],
                ),
                'vencendo' => array_map($this->formatarLinhaDeLote(...), $alertas['vencendo']),
                'total' => $alertas['total'],
                'dias_para_alerta_de_validade' => $alertas['dias_para_alerta_de_validade'],
            ],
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
