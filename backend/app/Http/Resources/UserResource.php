<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->name,
            'email' => $this->email,
            'perfil' => $this->role->value,
            'perfil_rotulo' => $this->role->rotulo(),
            'ativo' => $this->ativo,
            'empresa' => EmpresaResource::make($this->whenLoaded('empresa')),
            'permissoes' => [
                'gerencia_cadastros' => $this->gerenciaCadastros(),
                'gerencia_usuarios' => $this->gerenciaUsuarios(),
            ],

            'total_lotes' => $this->whenCounted('lotes'),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
