<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MateriaPrimaRequest;
use App\Http\Resources\MateriaPrimaResource;
use App\Models\MateriaPrima;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class MateriaPrimaController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', MateriaPrima::class);

        $materiasPrimas = MateriaPrima::query()
            ->busca($this->termoDeBusca($request))
            ->when(
                $request->filled('ativo'),
                fn ($q) => $q->where('ativo', $request->boolean('ativo')),
            )
            ->withCount(['consumos', 'recebimentos'])
            ->orderBy('nome')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return MateriaPrimaResource::collection($materiasPrimas);
    }

    public function store(MateriaPrimaRequest $request): JsonResponse
    {
        $materiaPrima = MateriaPrima::create($request->validated());
        $this->auditoria->registrarCriacao($materiaPrima);

        return MateriaPrimaResource::make($materiaPrima->loadCount('consumos'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(MateriaPrima $materiaPrima): MateriaPrimaResource
    {
        $this->authorize('view', $materiaPrima);

        return MateriaPrimaResource::make($materiaPrima->loadCount('consumos'));
    }

    public function update(MateriaPrimaRequest $request, MateriaPrima $materiaPrima): MateriaPrimaResource
    {
        $anteriores = $materiaPrima->getOriginal();
        $materiaPrima->update($request->validated());
        $this->auditoria->registrarAtualizacao($materiaPrima, $anteriores);

        return MateriaPrimaResource::make($materiaPrima->loadCount('consumos'));
    }

    public function destroy(MateriaPrima $materiaPrima): JsonResponse
    {
        $this->authorize('delete', $materiaPrima);

        $totalConsumos = $materiaPrima->consumos()->count();

        if ($totalConsumos > 0) {
            throw ValidationException::withMessages([
                'materia_prima' => "Esta matéria-prima já foi usada em {$totalConsumos} lote(s) e não pode ser excluída. "
                    .'Inative-a para tirá-la da lista de opções sem perder o histórico.',
            ]);
        }

        $totalRecebimentos = $materiaPrima->recebimentos()->count();

        if ($totalRecebimentos > 0) {
            throw ValidationException::withMessages([
                'materia_prima' => "Esta matéria-prima tem {$totalRecebimentos} recebimento(s) registrado(s) e não pode ser excluída. "
                    .'Inative-a para tirá-la da lista de opções sem perder o histórico.',
            ]);
        }

        $this->auditoria->registrarExclusao($materiaPrima);
        $materiaPrima->delete();

        return response()->json(null, 204);
    }
}
