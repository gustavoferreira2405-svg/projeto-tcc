<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    /** Autentica e devolve um token Sanctum para a SPA. */
    public function login(LoginRequest $request): JsonResponse
    {
        $usuario = User::where('email', $request->string('email'))->first();

        // Mensagem generica de proposito: nao revela se o e-mail existe.
        if (! $usuario || ! Hash::check($request->string('password'), $usuario->password)) {
            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha incorretos.',
            ]);
        }

        if (! $usuario->ativo) {
            throw ValidationException::withMessages([
                'email' => 'Este usuario esta inativo. Procure o administrador.',
            ]);
        }

        // Um token por sessao, sem revogar os demais: o mesmo gestor pode estar
        // no computador do escritorio e no celular do galpao ao mesmo tempo.
        // A validade e controlada pela expiracao configurada no Sanctum.
        $token = $usuario->createToken('spa')->plainTextToken;

        $this->auditoria->registrarLogin($usuario);

        return response()->json([
            'token' => $token,
            'usuario' => new UserResource($usuario),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $request->user()->currentAccessToken()->delete();

        $this->auditoria->registrarLogout($usuario);

        return response()->json(['mensagem' => 'Sessao encerrada.']);
    }

    /** Usado pela SPA na inicializacao para revalidar o token guardado. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
