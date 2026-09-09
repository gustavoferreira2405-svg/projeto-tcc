<?php

namespace App\Http\Resources;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Produto */
class ProdutoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'unidade_medida' => $this->unidade_medida,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,

            'total_lotes' => $this->whenCounted('lotes'),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
