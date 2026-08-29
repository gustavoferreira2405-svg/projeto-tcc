<?php

namespace App\Http\Resources;

use App\Models\LoteMateriaPrima;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin LoteMateriaPrima */
class LoteMateriaPrimaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'materia_prima_id' => $this->materia_prima_id,
            'materia_prima' => $this->whenLoaded('materiaPrima', fn () => [
                'id' => $this->materiaPrima->id,
                'nome' => $this->materiaPrima->nome,
                'unidade_medida' => $this->materiaPrima->unidade_medida,
            ]),
            'fornecedor_id' => $this->fornecedor_id,
            'fornecedor' => $this->whenLoaded('fornecedor', fn () => $this->fornecedor ? [
                'id' => $this->fornecedor->id,
                'nome' => $this->fornecedor->nome,
                'documento' => $this->fornecedor->documento,
                'contato' => $this->fornecedor->contato,
            ] : null),
            'lote_mp' => $this->lote_mp,
            'procedencia' => $this->procedencia,
            'principal' => $this->principal,
            'quantidade_utilizada' => $this->quantidade_utilizada,
            'custo_unitario' => $this->custo_unitario,
            'custo_total' => $this->custo_total,
        ];
    }
}
