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
            'lote_id' => $this->lote_id,
            // Presente na busca de rastreabilidade, onde a linha de consumo e
            // o resultado e o lote de producao e o destino a alcancar.
            'lote' => $this->whenLoaded('lote', fn () => [
                'id' => $this->lote->id,
                'codigo_lote' => $this->lote->codigo_lote,
                'data_fabricacao' => $this->lote->data_fabricacao?->toDateString(),
                'produto' => $this->lote->relationLoaded('produto') && $this->lote->produto
                    ? ['id' => $this->lote->produto->id, 'nome' => $this->lote->produto->nome]
                    : null,
            ]),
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
