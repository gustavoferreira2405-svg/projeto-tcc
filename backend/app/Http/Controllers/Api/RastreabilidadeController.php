<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoteMateriaPrimaResource;
use App\Models\Cliente;
use App\Models\Lote;
use App\Models\Recebimento;
use App\Services\DocumentoRastreabilidadeService;
use App\Services\RastreabilidadeService;
use App\Services\RelatorioRastreabilidadePeriodoService;
use App\Support\Decimal;
use App\Support\EmpresaAtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class RastreabilidadeController extends Controller
{
    public function __construct(private readonly RastreabilidadeService $rastreabilidade) {}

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
                'destinos' => $percurso['destinos'],
                'resumo' => $percurso['resumo'],
            ],
        ]);
    }

    public function pdfDoLote(Request $request, string $codigoLote, DocumentoRastreabilidadeService $documento): Response
    {
        $this->authorize('viewAny', Lote::class);

        $lote = Lote::where('codigo_lote', $codigoLote)->firstOrFail();

        return response($documento->pdfDoLote($lote, $request->user()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$documento->nomeDoArquivo($lote).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function pdfDoPeriodo(Request $request, RelatorioRastreabilidadePeriodoService $relatorio): Response
    {
        $this->authorize('viewAny', Lote::class);

        $dados = $request->validate([
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after_or_equal:data_inicio'],
            'produto_id' => ['nullable', 'integer', EmpresaAtual::existe('produtos')],
        ]);

        $inicio = Carbon::parse($dados['data_inicio'])->toDateString();
        $fim = Carbon::parse($dados['data_fim'])->toDateString();
        $produtoId = isset($dados['produto_id']) ? (int) $dados['produto_id'] : null;

        return response($relatorio->pdf($inicio, $fim, $produtoId, $request->user()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$relatorio->nomeDoArquivo($inicio, $fim).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function cliente(Cliente $cliente): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        return response()->json(['data' => $this->rastreabilidade->cliente($cliente)]);
    }

    public function jusante(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);

        $dados = $request->validate([

            'recebimento_id' => ['nullable', 'integer', EmpresaAtual::existe('recebimentos')],

            'materia_prima_id' => ['nullable', 'integer', EmpresaAtual::existe('materias_primas')],
            'lote_mp' => ['nullable', 'string', 'max:60'],
        ]);

        $recebimento = $this->resolverRecebimento($dados);
        $percurso = $this->rastreabilidade->jusante($recebimento);

        $percurso['resumo'] = [
            'lotes_afetados' => $percurso['resumo']['lotes_afetados'],
            'quantidade_recebida' => Decimal::quantidade($percurso['resumo']['quantidade_recebida']),
            'quantidade_total_consumida' => Decimal::quantidade($percurso['resumo']['quantidade_total_consumida']),
            'saldo_em_estoque' => Decimal::quantidade($percurso['resumo']['saldo_em_estoque']),
            'volume_total_produzido' => Decimal::quantidade($percurso['resumo']['volume_total_produzido']),
            'clientes_atingidos' => $percurso['resumo']['clientes_atingidos'],
        ];

        return response()->json(['data' => $percurso]);
    }

    /** @param  array<string, mixed>  $dados */
    private function resolverRecebimento(array $dados): Recebimento
    {
        if (filled($dados['recebimento_id'] ?? null)) {
            return Recebimento::findOrFail($dados['recebimento_id']);
        }

        if (blank($dados['materia_prima_id'] ?? null) || blank($dados['lote_mp'] ?? null)) {
            throw ValidationException::withMessages([
                'lote_mp' => 'Informe o recebimento, ou a matéria-prima junto com o número do lote.',
            ]);
        }

        return Recebimento::where('materia_prima_id', $dados['materia_prima_id'])
            ->where('numero_lote', $dados['lote_mp'])
            ->firstOrFail();
    }

    public function busca(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lote::class);

        $filtros = $request->validate([
            'lote_mp' => ['nullable', 'string', 'max:60'],
            'procedencia' => ['nullable', 'string', 'max:200'],
            'fornecedor_id' => ['nullable', 'integer', EmpresaAtual::existe('fornecedores')],
            'materia_prima_id' => ['nullable', 'integer', EmpresaAtual::existe('materias_primas')],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
        ]);

        $consumos = $this->rastreabilidade->busca($filtros, $this->porPagina($request));

        return LoteMateriaPrimaResource::collection($consumos);
    }
}
