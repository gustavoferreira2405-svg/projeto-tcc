<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoteRequest;
use App\Http\Resources\LoteResource;
use App\Models\Lote;
use App\Models\Produto;
use App\Services\AuditoriaService;
use App\Services\CodigoLoteService;
use App\Services\LoteService;
use App\Support\EmpresaAtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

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
            ->orderByDesc('data_fabricacao')
            ->orderByDesc('id')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return LoteResource::collection($lotes);
    }

    public function store(LoteRequest $request): JsonResponse
    {
        $lote = $this->lotes->criar($request->validated(), $request->user());
        $this->auditoria->registrarCriacao($lote);

        return LoteResource::make($lote->load(self::RELACOES))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Lote $lote): LoteResource
    {
        $this->authorize('view', $lote);

        return LoteResource::make($lote->load(self::RELACOES));
    }

    public function update(LoteRequest $request, Lote $lote): LoteResource
    {
        $anteriores = $lote->getOriginal();
        $atualizado = $this->lotes->atualizar($lote, $request->validated());
        $this->auditoria->registrarAtualizacao($atualizado, $anteriores);

        return LoteResource::make($atualizado->load(self::RELACOES));
    }

    public function destroy(Lote $lote): JsonResponse
    {
        $this->authorize('delete', $lote);

        $this->auditoria->registrarExclusao($lote);
        $lote->delete();

        return response()->json(null, 204);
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
