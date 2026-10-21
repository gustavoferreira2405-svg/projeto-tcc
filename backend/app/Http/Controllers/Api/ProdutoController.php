<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProdutoRequest;
use App\Http\Resources\ProdutoResource;
use App\Models\Produto;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class ProdutoController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Produto::class);

        $produtos = Produto::query()
            ->busca($this->termoDeBusca($request))
            ->when(
                $request->filled('ativo'),
                fn ($q) => $q->where('ativo', $request->boolean('ativo')),
            )
            ->withCount(['lotes', 'lotes as lotes_no_historico' => fn ($q) => $q->withTrashed()])
            ->orderBy('nome')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return ProdutoResource::collection($produtos);
    }

    public function store(ProdutoRequest $request): JsonResponse
    {
        $produto = Produto::create($request->validated());
        $this->auditoria->registrarCriacao($produto);

        return ProdutoResource::make($produto->loadCount('lotes'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Produto $produto): ProdutoResource
    {
        $this->authorize('view', $produto);

        return ProdutoResource::make($produto->loadCount('lotes'));
    }

    public function update(ProdutoRequest $request, Produto $produto): ProdutoResource
    {
        $anteriores = $produto->getOriginal();
        $produto->update($request->validated());
        $this->auditoria->registrarAtualizacao($produto, $anteriores);

        return ProdutoResource::make($produto->loadCount('lotes'));
    }

    public function destroy(Produto $produto): JsonResponse
    {
        $this->authorize('delete', $produto);

        $totalLotes = $produto->lotes()->withTrashed()->count();

        if ($totalLotes > 0) {
            throw ValidationException::withMessages([
                'produto' => "Este produto tem {$totalLotes} lote(s) no histórico e não pode ser excluído. "
                    .'Inative-o para tirá-lo da lista de opções sem perder o histórico.',
            ]);
        }

        $this->auditoria->registrarExclusao($produto);
        $produto->delete();

        return response()->json(null, 204);
    }
}
