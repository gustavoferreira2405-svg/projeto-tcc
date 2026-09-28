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
        $usuario = User::where('email', $request->string('email'))->first();

        if (! $usuario || ! Hash::check($request->string('password'), $usuario->password)) {
            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha incorretos.',
            ]);
        }

        if (! $usuario->ativo) {
            throw ValidationException::withMessages([
                'email' => 'Este usuário está inativo. Procure o administrador da empresa.',
            ]);
        }

        $token = $usuario->createToken('spa')->plainTextToken;

        $this->auditoria->registrarLogin($usuario);

        return response()->json([
            'token' => $token,
            'usuario' => new UserResource($usuario->load('empresa')),
        ]);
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
        return new UserResource($request->user()->load('empresa'));
    }
}
