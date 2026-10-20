<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\EmpresaAtual;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuditoriaService
{
    public function __construct(private readonly Request $request) {}

    public function registrarLogin(User $usuario): void
    {
        $this->registrar('login', 'User', $usuario->id, usuario: $usuario);
    }

    public function registrarFalhaDeLogin(string $email, ?User $usuario, string $motivo): void
    {
        if (! $usuario) {
            Log::warning('Tentativa de login com e-mail não cadastrado.', ['email' => $email, 'ip' => $this->request->ip()]);

            return;
        }

        $this->registrar('login_falhou', 'User', $usuario->id, novos: ['email' => $email, 'motivo' => $motivo], usuario: $usuario);
    }

    public function registrarLogout(User $usuario): void
    {
        $this->registrar('logout', 'User', $usuario->id, usuario: $usuario);
    }

    public function registrarAberturaDeConta(User $usuario): void
    {
        $empresa = $usuario->empresa;

        $this->registrar('criou', 'Empresa', $empresa?->id, novos: $empresa?->attributesToArray(), usuario: $usuario);
        $this->registrar('criou', 'User', $usuario->id, novos: $usuario->attributesToArray(), usuario: $usuario);
    }

    public function registrarCriacao(Model $modelo): void
    {
        $this->registrar('criou', class_basename($modelo), $modelo->getKey(), novos: $modelo->attributesToArray());
    }

    /** @param  array<string, mixed>  $anteriores */
    public function registrarAtualizacao(Model $modelo, array $anteriores): void
    {
        $this->registrar(
            'atualizou',
            class_basename($modelo),
            $modelo->getKey(),
            anteriores: $anteriores,
            novos: $modelo->attributesToArray(),
        );
    }

    public function registrarExclusao(Model $modelo): void
    {
        $this->registrar('excluiu', class_basename($modelo), $modelo->getKey(), anteriores: $modelo->attributesToArray());
    }

    /**
     * @param  array<string, mixed>|null  $anteriores
     * @param  array<string, mixed>|null  $novos
     */
    private function registrar(
        string $acao,
        string $entidade,
        int|string|null $entidadeId,
        ?array $anteriores = null,
        ?array $novos = null,
        ?User $usuario = null,
    ): void {
        $autor = $usuario ?? $this->request->user();

        AuditLog::create([
            'empresa_id' => $autor?->empresa_id ?? EmpresaAtual::id(),
            'user_id' => $autor?->id,
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'dados_anteriores' => $anteriores === null ? null : $this->ocultarSensiveis($anteriores),
            'dados_novos' => $novos === null ? null : $this->ocultarSensiveis($novos),
            'ip' => $this->request->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function ocultarSensiveis(array $dados): array
    {
        foreach (['password', 'remember_token'] as $campo) {
            unset($dados[$campo]);
        }

        return $dados;
    }
}
