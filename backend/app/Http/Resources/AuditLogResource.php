<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
class AuditLogResource extends JsonResource
{
    /** Campos que nunca devem sair da auditoria, mesmo mascarados. */
    private const OCULTOS = ['password', 'remember_token'];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'acao' => $this->acao,
            'entidade' => $this->entidade,
            'entidade_id' => $this->entidade_id,
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario ? [
                'id' => $this->usuario->id,
                'nome' => $this->usuario->name,
                'email' => $this->usuario->email,
            ] : null),
            'ip' => $this->ip,
            'registrado_em' => $this->created_at?->toIso8601String(),
            // Só os campos que mudaram: o log completo de um lote traria
            // dezenas de colunas iguais e esconderia o que importa.
            'alteracoes' => $this->alteracoes(),
        ];
    }

    /** @return array<int, array{campo: string, de: mixed, para: mixed}> */
    private function alteracoes(): array
    {
        $anteriores = $this->dados_anteriores ?? [];
        $novos = $this->dados_novos ?? [];

        $campos = array_diff(
            array_unique([...array_keys($anteriores), ...array_keys($novos)]),
            [...self::OCULTOS, 'created_at', 'updated_at'],
        );

        $alteracoes = [];

        foreach ($campos as $campo) {
            $de = $anteriores[$campo] ?? null;
            $para = $novos[$campo] ?? null;

            if ($de === $para) {
                continue;
            }

            $alteracoes[] = ['campo' => $campo, 'de' => $de, 'para' => $para];
        }

        return $alteracoes;
    }
}
