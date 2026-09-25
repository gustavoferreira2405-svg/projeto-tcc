<?php

namespace App\Http\Controllers\Api;

use App\Enums\PerfilUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class UsuarioController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $usuarios = User::query()
            ->where('empresa_id', $request->user()->empresa_id)
            ->when($request->filled('busca'), fn ($q) => $q->where(
                fn ($grupo) => $grupo
                    ->where('name', 'ilike', '%'.$this->termoDeBusca($request).'%')
                    ->orWhere('email', 'ilike', '%'.$this->termoDeBusca($request).'%')
            ))
            ->when($request->filled('perfil'), fn ($q) => $q->where('role', $request->query('perfil')))
            ->when($request->filled('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->withCount('lotes')
            ->orderBy('name')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return UserResource::collection($usuarios);
    }

    public function store(UsuarioRequest $request): JsonResponse
    {
        $usuario = new User($request->validated());
        $usuario->empresa_id = $request->user()->empresa_id;
        $usuario->save();

        $this->auditoria->registrarCriacao($usuario);

        return UserResource::make($usuario->loadCount('lotes'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(User $usuario): UserResource
    {
        $this->authorize('view', $usuario);

        return UserResource::make($usuario->loadCount('lotes'));
    }

    public function update(UsuarioRequest $request, User $usuario): UserResource
    {
        $anteriores = $usuario->getOriginal();
        $dados = $request->validated();

        if (blank($dados['password'] ?? null)) {
            unset($dados['password']);
        }

        $usuario->update($dados);
        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return UserResource::make($usuario->loadCount('lotes'));
    }

    public function destroy(User $usuario): JsonResponse
    {
        $this->authorize('delete', $usuario);

        if ($usuario->ehAdmin() && $usuario->ativo && $this->ultimoAdministradorAtivo($usuario)) {
            throw ValidationException::withMessages([
                'usuario' => 'Este é o último administrador ativo. Promova outro usuário antes de inativá-lo.',
            ]);
        }

        $anteriores = $usuario->getOriginal();
        $usuario->update(['ativo' => false]);

        $usuario->tokens()->delete();
        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return response()->json([
            'mensagem' => 'Usuário inativado. O histórico de lotes registrado por ele foi preservado.',
            'data' => UserResource::make($usuario->loadCount('lotes'))->resolve(),
        ]);
    }

    private function ultimoAdministradorAtivo(User $usuario): bool
    {
        return User::where('empresa_id', $usuario->empresa_id)
            ->where('role', PerfilUsuario::Admin)
            ->where('ativo', true)
            ->whereKeyNot($usuario->getKey())
            ->doesntExist();
    }
}
