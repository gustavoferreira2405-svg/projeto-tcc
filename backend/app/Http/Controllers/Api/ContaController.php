<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgaoDeRegistro;
use App\Enums\PerfilUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroRequest;
use App\Http\Resources\UserResource;
use App\Models\Empresa;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Support\Limites;
use App\Support\RegrasDeConta;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class ContaController extends Controller
{
    private const RESPOSTA_ESQUECI_SENHA = 'Se houver uma conta ativa com este e-mail, enviamos um link para criar uma nova senha.';

    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function opcoes(): JsonResponse
    {
        return response()->json([
            'data' => [
                'ufs' => RegrasDeConta::UFS,
                'orgaos_de_registro' => OrgaoDeRegistro::opcoes(),
                'senha_minima' => RegrasDeConta::SENHA_MINIMA,
            ],
        ]);
    }

    public function registrar(RegistroRequest $request): JsonResponse
    {
        $dados = $request->validated();

        $usuario = DB::transaction(function () use ($dados) {
            $empresa = Empresa::create($dados['empresa']);

            $usuario = new User([
                'name' => $dados['usuario']['nome'],
                'email' => $dados['usuario']['email'],
                'password' => $dados['usuario']['password'],
                'role' => PerfilUsuario::Admin,
                'ativo' => true,
            ]);
            $usuario->empresa_id = $empresa->id;
            $usuario->save();

            return $usuario;
        });

        $this->auditoria->registrarAberturaDeConta($usuario);

        return response()->json([
            'token' => $usuario->createToken('spa')->plainTextToken,
            'usuario' => new UserResource($usuario->load('empresa')),
        ], 201);
    }

    public function esqueciSenha(Request $request): JsonResponse
    {
        $dados = $request->validate(
            ['email' => ['required', 'email', 'max:255']],
            ['email.required' => 'Informe o e-mail da sua conta.', 'email.email' => 'Informe um e-mail válido.'],
        );

        Password::sendResetLink([
            'email' => mb_strtolower(trim($dados['email'])),
            'ativo' => true,
        ]);

        return response()->json(['mensagem' => self::RESPOSTA_ESQUECI_SENHA]);
    }

    public function redefinirSenha(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => RegrasDeConta::senhaNova(),
        ], [
            ...RegrasDeConta::mensagensDeSenha(),
            'token.required' => 'O link de redefinição está incompleto. Abra de novo o link do e-mail.',
        ]);

        $status = Password::reset(
            [
                'email' => mb_strtolower(trim($dados['email'])),
                'ativo' => true,
                'password' => $dados['password'],
                'token' => $dados['token'],
            ],
            function (User $usuario, string $senha): void {
                $usuario->forceFill(['password' => $senha])->save();
                $usuario->tokens()->delete();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'token' => $status === Password::RESET_THROTTLED
                    ? 'Aguarde alguns instantes antes de tentar de novo.'
                    : 'Este link de redefinição é inválido ou já expirou. Peça um novo.',
            ]);
        }

        return response()->json(['mensagem' => 'Senha redefinida. Entre com a nova senha.']);
    }

    public function alterarSenha(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'senha_atual' => ['required', 'string'],
            'password' => RegrasDeConta::senhaNova(),
        ], [
            ...RegrasDeConta::mensagensDeSenha(),
            'senha_atual.required' => 'Informe a senha atual.',
        ]);

        $usuario = $request->user();

        if (! Hash::check($dados['senha_atual'], $usuario->password)) {
            throw ValidationException::withMessages(['senha_atual' => 'A senha atual não confere.']);
        }

        if (Hash::check($dados['password'], $usuario->password)) {
            throw ValidationException::withMessages(['password' => 'A nova senha precisa ser diferente da atual.']);
        }

        $anteriores = $usuario->getOriginal();
        $usuario->update(['password' => $dados['password']]);

        $sessaoAtual = $usuario->currentAccessToken();
        $usuario->tokens()
            ->when($sessaoAtual instanceof PersonalAccessToken, fn ($q) => $q->whereKeyNot($sessaoAtual->getKey()))
            ->delete();

        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return response()->json([
            'mensagem' => 'Senha alterada. Outras sessões abertas com a senha antiga foram encerradas.',
        ]);
    }

    public function atualizarPerfil(Request $request): UserResource
    {
        $usuario = $request->user();

        $request->merge([
            'nome' => trim((string) $request->input('nome')),
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:'.Limites::NOME_MAXIMO],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
        ], [
            'nome.required' => 'Informe seu nome.',
            'email.unique' => 'Este e-mail já está em uso por outra conta.',
        ]);

        $anteriores = $usuario->getOriginal();
        $usuario->update(['name' => $dados['nome'], 'email' => $dados['email']]);
        $this->auditoria->registrarAtualizacao($usuario, $anteriores);

        return new UserResource($usuario->load('empresa'));
    }
}
