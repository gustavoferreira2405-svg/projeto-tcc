<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Registro de auditoria das operacoes sensiveis (RNF de seguranca).
 *
 * Escreve apenas: nada aqui atualiza nem remove linhas de audit_logs.
 */
class AuditoriaService
{
    public function __construct(private readonly Request $request) {}

    public function registrarLogin(User $usuario): void
    {
        $this->registrar('login', 'User', $usuario->id, usuario: $usuario);
    }

    public function registrarLogout(User $usuario): void
    {
        $this->registrar('logout', 'User', $usuario->id, usuario: $usuario);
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
        AuditLog::create([
            'user_id' => $usuario?->id ?? $this->request->user()?->id,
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
