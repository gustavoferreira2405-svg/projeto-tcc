<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoteRequest;
use App\Http\Resources\LoteResource;
use App\Models\Lote;
use App\Models\Produto;
use App\Services\AuditoriaService;
use App\Services\CodigoLoteService;
use App\Services\ConferenciaDeValores;
use App\Services\LoteService;
use App\Support\EmpresaAtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class LoteController extends Controller
{
    private const RELACOES = [
        'produto',
        'usuario',
        'materiasPrimas.materiaPrima',
        'materiasPrimas.recebimento.fornecedor',
    ];

    public function __construct(
        private readonly LoteService $lotes,
        private readonly CodigoLoteService $codigos,
        private readonly AuditoriaService $auditoria,
        private readonly ConferenciaDeValores $conferencia,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lote::class);

        $lotes = Lote::query()
            ->periodo($request->query('data_inicio'), $request->query('data_fim'))
            ->doProduto($request->query('produto_id'))
            ->when(
                $request->filled('codigo_lote'),
                fn ($q) => $q->where('codigo_lote', 'ilike', '%'.$request->query('codigo_lote').'%'),
            )

            ->with(self::RELACOES)
            ->withSum('itensExpedidos as quantidade_expedida', 'quantidade')
            ->withCount('itensExpedidos')
            ->orderByDesc('data_fabricacao')
            ->orderByDesc('id')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return LoteResource::collection($lotes);
    }

    public function store(LoteRequest $request): JsonResponse
    {
        $dados = $request->dadosDoRegistro();
        $conferencia = $this->conferencia->lote($dados, null, $request->avisosConfirmados());

        $lote = $this->lotes->criar($dados, $request->user());
        $this->auditoria->registrarCriacao($lote, $conferencia);

        return LoteResource::make($this->carregar($lote))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Lote $lote): LoteResource
    {
        $this->authorize('view', $lote);

        return LoteResource::make($this->carregar($lote));
    }

    public function update(LoteRequest $request, Lote $lote): LoteResource
    {
        $dados = $request->dadosDoRegistro();
        $conferencia = $this->conferencia->lote($dados, $lote, $request->avisosConfirmados());

        $anteriores = $this->auditoria->retrato($lote);
        $atualizado = $this->lotes->atualizar($lote, $dados);
        $this->auditoria->registrarAtualizacao($atualizado, $anteriores, $conferencia);

        return LoteResource::make($this->carregar($atualizado));
    }

    public function destroy(Lote $lote): JsonResponse
    {
        $this->authorize('delete', $lote);

        $clientes = $lote->itensExpedidos()->with('expedicao')->get()->pluck('expedicao.cliente_id')->unique()->count();

        if ($clientes > 0) {
            throw ValidationException::withMessages([
                'lote' => "Este lote já foi expedido para {$clientes} cliente(s) e não pode ser excluído, "
                    .'pois é a origem registrada dessas entregas.',
            ]);
        }

        $this->auditoria->registrarExclusao($lote);
        $lote->delete();

        return response()->json(null, 204);
    }

    private function carregar(Lote $lote): Lote
    {
        return $lote->load(self::RELACOES)->loadSum('itensExpedidos as quantidade_expedida', 'quantidade');
    }

    public function proximoCodigo(Request $request): JsonResponse
    {
        $this->authorize('create', Lote::class);

        $dados = $request->validate([
            'produto_id' => ['required', 'integer', EmpresaAtual::existe('produtos')],
            'data_fabricacao' => ['required', 'date'],
        ]);

        $produto = Produto::findOrFail($dados['produto_id']);

        return response()->json([
            'data' => [
                'codigo_lote' => $this->codigos->gerar($produto, Carbon::parse($dados['data_fabricacao'])),
                'previa' => true,
            ],
        ]);
    }
}
