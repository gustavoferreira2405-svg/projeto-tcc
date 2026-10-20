<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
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
            ->when($request->filled('nivel'), fn ($q) => $q->where('role', $request->query('nivel')))
            ->when($request->filled('ativo'), fn ($q) => $q->where('ativo', $request->boolean('ativo')))
            ->withCount('lotes')
            ->orderBy('name')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return UserResource::collection($usuarios);
    }

    public function store(UsuarioRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $usuario = new User([
            'name' => $dados['name'],
            'email' => $dados['email'],
            'password' => $dados['password'],
        ]);
        $usuario->forceFill([
            'role' => Role::from($dados['role']),
            'ativo' => $dados['ativo'] ?? true,
        ]);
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

        $usuario->fill(['name' => $dados['name'], 'email' => $dados['email']]);

        if (filled($dados['password'] ?? null)) {
            $usuario->password = $dados['password'];
        }

        $usuario->forceFill(['role' => Role::from($dados['role'])]);

        if (array_key_exists('ativo', $dados)) {
            $usuario->forceFill(['ativo' => (bool) $dados['ativo']]);
        }

        $perdeAcessosAntigos = $usuario->isDirty(['role', 'password']) || ($usuario->isDirty('ativo') && ! $usuario->ativo);

        $usuario->save();

        if ($perdeAcessosAntigos) {
            $usuario->encerrarAcessos();
        }

        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return UserResource::make($usuario->loadCount('lotes'));
    }

    public function destroy(User $usuario): JsonResponse
    {
        $this->authorize('delete', $usuario);

        if ($usuario->ehAdministrador() && $usuario->ativo && $this->ultimoAdministradorAtivo($usuario)) {
            throw ValidationException::withMessages([
                'usuario' => 'Este é o último administrador ativo. Promova outro usuário antes de desativá-lo.',
            ]);
        }

        $anteriores = $usuario->getOriginal();
        $usuario->forceFill(['ativo' => false])->save();

        $usuario->encerrarAcessos();
        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return response()->json([
            'mensagem' => 'Usuário desativado. O histórico de registros feitos por ele foi preservado.',
            'data' => UserResource::make($usuario->loadCount('lotes'))->resolve(),
        ]);
    }

    private function ultimoAdministradorAtivo(User $usuario): bool
    {
        return User::where('empresa_id', $usuario->empresa_id)
            ->where('role', Role::Administrador)
            ->where('ativo', true)
            ->whereKeyNot($usuario->getKey())
            ->doesntExist();
    }
}
