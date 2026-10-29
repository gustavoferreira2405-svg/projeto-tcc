<?php

namespace App\Http\Resources;

use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LoteMateriaPrima
 * A origem (numero do lote, procedencia, fornecedor) vem do recebimento, nao
 * mais de colunas repetidas nesta linha. Os campos continuam no mesmo lugar do
 * JSON para nao quebrar quem consome a API. O que mudou foi de onde saem.
 */
class LoteMateriaPrimaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $recebimento = $this->whenLoaded('recebimento');

        return [
            'id' => $this->id,
            'lote_id' => $this->lote_id,
            'recebimento_id' => $this->recebimento_id,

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
            'recebimento_codigo' => $this->whenLoaded('recebimento', fn () => $this->recebimento->codigo),
            'lote_mp' => $this->whenLoaded('recebimento', fn () => $this->recebimento->numero_lote),
            'procedencia' => $this->whenLoaded('recebimento', fn () => $this->recebimento->procedencia),
            'documento_fiscal' => $this->whenLoaded('recebimento', fn () => $this->recebimento->documento_fiscal),
            'fornecedor_id' => $this->whenLoaded('recebimento', fn () => $this->recebimento->fornecedor_id),
            'fornecedor' => $this->when(
                $recebimento instanceof Recebimento && $recebimento->relationLoaded('fornecedor'),
                fn () => $this->recebimento->fornecedor ? [
                    'id' => $this->recebimento->fornecedor->id,
                    'nome' => $this->recebimento->fornecedor->nome,
                    'documento' => $this->recebimento->fornecedor->documento,
                    'contato' => $this->recebimento->fornecedor->contato,
                ] : null,
            ),
            'principal' => $this->principal,
            'quantidade_utilizada' => $this->quantidade_utilizada,
            $this->mergeWhen((bool) $request->user()?->can('ver-custos'), fn () => [
                'custo_unitario' => $this->custo_unitario,
                'custo_total' => $this->custo_total,
            ]),
        ];
    }
}
