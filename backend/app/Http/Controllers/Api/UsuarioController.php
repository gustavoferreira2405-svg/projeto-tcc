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
        // Autorizacao (create) aplicada pelo FormRequest, antes da validacao.
        $usuario = User::create($request->validated());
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
        // Autorizacao (update) aplicada pelo FormRequest, antes da validacao.
        $anteriores = $usuario->getOriginal();
        $dados = $request->validated();

        // Senha em branco na edicao significa "manter a atual".
        if (blank($dados['password'] ?? null)) {
            unset($dados['password']);
        }

        $usuario->update($dados);
        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return UserResource::make($usuario->loadCount('lotes'));
    }

    /**
     * Inativa em vez de excluir.
     *
     * Todo lote guarda quem o registrou; apagar o usuario deixaria o historico
     * produtivo sem responsavel — e a FK e restritiva justamente por isso.
     */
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
        // Sessoes abertas do usuario inativado deixam de valer na hora.
        $usuario->tokens()->delete();
        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return response()->json([
            'mensagem' => 'Usuário inativado. O histórico de lotes registrado por ele foi preservado.',
            'data' => UserResource::make($usuario->loadCount('lotes'))->resolve(),
        ]);
    }

    private function ultimoAdministradorAtivo(User $usuario): bool
    {
        return User::where('role', PerfilUsuario::Admin)
            ->where('ativo', true)
            ->whereKeyNot($usuario->getKey())
            ->doesntExist();
    }
}
