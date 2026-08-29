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
            // A interface usa isto para explicar por que um produto so pode ser
            // inativado, nunca excluido.
            'total_lotes' => $this->whenCounted('lotes'),
            'criado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
