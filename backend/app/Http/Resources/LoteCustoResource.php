<?php

namespace App\Http\Resources;

use App\Models\LoteCusto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LoteCusto */
class LoteCustoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tipo' => $this->tipo->value,
            'tipo_rotulo' => $this->tipo->rotulo(),
            'descricao' => $this->descricao,
            'valor' => $this->valor,
        ];
    }
}
