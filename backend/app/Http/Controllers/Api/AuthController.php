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

    public function login(LoginRequest $request): JsonResponse
    {
        $email = (string) $request->string('email');
        $usuario = User::where('email', $email)->first();

        if (! $usuario || ! Hash::check($request->string('password'), $usuario->password)) {
            $this->auditoria->registrarFalhaDeLogin($email, $usuario, 'senha incorreta');

            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha incorretos.',
            ]);
        }

        if (! $usuario->ativo) {
            $this->auditoria->registrarFalhaDeLogin($email, $usuario, 'usuário desativado');

            throw ValidationException::withMessages([
                'email' => 'Este usuário está desativado. Procure o administrador da empresa.',
            ]);
        }

        $token = $usuario->createToken('spa')->plainTextToken;

        $this->auditoria->registrarLogin($usuario);

        return response()->json([
            'token' => $token,
            'usuario' => new UserResource($usuario->load('empresa')),
            'sessao' => $this->sessao(),
        ]);
    }

    /** @return array{inatividade_minutos: int} */
    private function sessao(): array
    {
        return ['inatividade_minutos' => (int) config('acesso.inatividade_minutos')];
    }

    public function logout(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $request->user()->currentAccessToken()->delete();

        $this->auditoria->registrarLogout($usuario);

        return response()->json(['mensagem' => 'Sessão encerrada.']);
    }

    public function me(Request $request): UserResource
    {
        return (new UserResource($request->user()->load('empresa')))->additional(['sessao' => $this->sessao()]);
    }
}
