<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\InformaAcoes;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    use InformaAcoes;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->name,
            'email' => $this->email,
            'nivel' => $this->role->value,
            'nivel_rotulo' => $this->role->rotulo(),
            'ativo' => $this->ativo,
            'empresa' => EmpresaResource::make($this->whenLoaded('empresa')),
            'permissoes' => $this->role->permissoes(),
            'tela_inicial' => $this->role->telaInicial(),

            'total_lotes' => $this->whenCounted('lotes'),
            'criado_em' => $this->created_at?->toIso8601String(),
            'acoes' => $this->acoesPermitidas($request, podeSerExcluido: (bool) $this->ativo),
        ];
    }
}
