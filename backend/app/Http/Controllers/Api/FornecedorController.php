<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FornecedorRequest;
use App\Http\Resources\FornecedorResource;
use App\Models\Fornecedor;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class FornecedorController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Fornecedor::class);

        $fornecedores = Fornecedor::query()
            ->busca($this->termoDeBusca($request))
            ->withCount('fornecimentos')
            ->orderBy('nome')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return FornecedorResource::collection($fornecedores);
    }

    public function store(FornecedorRequest $request): JsonResponse
    {
        // Autorizacao (create) aplicada pelo FormRequest, antes da validacao.

        $fornecedor = Fornecedor::create($request->validated());
        $this->auditoria->registrarCriacao($fornecedor);

        return FornecedorResource::make($fornecedor->loadCount('fornecimentos'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Fornecedor $fornecedor): FornecedorResource
    {
        $this->authorize('view', $fornecedor);

        return FornecedorResource::make($fornecedor->loadCount('fornecimentos'));
    }

    public function update(FornecedorRequest $request, Fornecedor $fornecedor): FornecedorResource
    {
        // Autorizacao (update) aplicada pelo FormRequest, antes da validacao.

        $anteriores = $fornecedor->getOriginal();
        $fornecedor->update($request->validated());
        $this->auditoria->registrarAtualizacao($fornecedor, $anteriores);

        return FornecedorResource::make($fornecedor->loadCount('fornecimentos'));
    }

    /**
     * Fornecedor ja vinculado a lotes de materia-prima e a prova documental da
     * procedencia. Excluir apagaria a origem registrada, entao e bloqueado.
     */
    public function destroy(Fornecedor $fornecedor): JsonResponse
    {
        $this->authorize('delete', $fornecedor);

        $totalFornecimentos = $fornecedor->fornecimentos()->count();

        if ($totalFornecimentos > 0) {
            throw ValidationException::withMessages([
                'fornecedor' => "Este fornecedor consta em {$totalFornecimentos} lote(s) de matéria-prima "
                    .'e não pode ser excluído, pois é a origem registrada dessas entregas.',
            ]);
        }

        $this->auditoria->registrarExclusao($fornecedor);
        $fornecedor->delete();

        return response()->json(null, 204);
    }
}
