<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\InformaAcoes;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Expedicao */
class ExpedicaoResource extends JsonResource
{
    use InformaAcoes;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'cliente_id' => $this->cliente_id,
            'cliente' => $this->whenLoaded('cliente', fn () => [
                'id' => $this->cliente->id,
                'nome' => $this->cliente->nome,
                'documento' => $this->cliente->documento,
                'localidade' => $this->cliente->localidade(),
            ]),
            'data_expedicao' => $this->data_expedicao?->toDateString(),
            'documento_fiscal' => $this->documento_fiscal,
            'observacoes' => $this->observacoes,
            'registrado_por' => $this->whenLoaded('usuario', fn () => [
                'id' => $this->usuario->id,
                'nome' => $this->usuario->name,
            ]),
            'itens' => $this->whenLoaded('itens', fn () => $this->itens->map(fn (ExpedicaoItem $item) => [
                'id' => $item->id,
                'lote_id' => $item->lote_id,
                'quantidade' => Decimal::quantidade((float) $item->quantidade),
                'lote' => $item->relationLoaded('lote') && $item->lote ? [
                    'id' => $item->lote->id,
                    'codigo_lote' => $item->lote->codigo_lote,
                    'produto' => $item->lote->relationLoaded('produto') ? $item->lote->produto?->nome : null,
                    'unidade_medida' => $item->lote->unidade_medida,
                    'data_fabricacao' => $item->lote->data_fabricacao?->toDateString(),
                    'data_validade' => $item->lote->data_validade?->toDateString(),
                ] : null,
            ])->values()),
            'total_itens' => $this->whenLoaded('itens', fn () => $this->itens->count()),
            'criado_em' => $this->created_at?->toIso8601String(),
            'acoes' => $this->acoesPermitidas($request),
        ];
    }
}
