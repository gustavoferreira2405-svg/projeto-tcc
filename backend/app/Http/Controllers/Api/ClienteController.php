<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ClienteRequest;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class ClienteController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Cliente::class);

        $clientes = Cliente::query()
            ->busca($this->termoDeBusca($request))
            ->when($request->filled('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->withCount('expedicoes')
            ->orderBy('nome')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return ClienteResource::collection($clientes);
    }

    public function store(ClienteRequest $request): JsonResponse
    {
        $cliente = Cliente::create($request->validated());
        $this->auditoria->registrarCriacao($cliente);

        return ClienteResource::make($cliente->loadCount('expedicoes'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Cliente $cliente): ClienteResource
    {
        $this->authorize('view', $cliente);

        return ClienteResource::make($cliente->loadCount('expedicoes'));
    }

    public function update(ClienteRequest $request, Cliente $cliente): ClienteResource
    {
        $anteriores = $cliente->getOriginal();
        $cliente->update($request->validated());
        $this->auditoria->registrarAtualizacao($cliente, $anteriores);

        return ClienteResource::make($cliente->loadCount('expedicoes'));
    }

    public function destroy(Cliente $cliente): JsonResponse
    {
        $this->authorize('delete', $cliente);

        $total = $cliente->expedicoes()->withTrashed()->count();

        if ($total > 0) {
            throw ValidationException::withMessages([
                'cliente' => "Este cliente recebeu {$total} expedição(ões) e não pode ser excluído, "
                    .'pois é o destino registrado desses lotes. Se ele parou de comprar, marque como inativo.',
            ]);
        }

        $this->auditoria->registrarExclusao($cliente);
        $cliente->delete();

        return response()->json(null, 204);
    }
}
