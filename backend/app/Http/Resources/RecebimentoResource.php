<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\InformaAcoes;
use App\Models\Recebimento;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Recebimento */
class RecebimentoResource extends JsonResource
{
    use InformaAcoes;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $recebido = $this->quantidade_recebida === null ? null : (float) $this->quantidade_recebida;

        $somaCarregada = array_key_exists('total_consumido', $this->resource->getAttributes());
        $consumido = $somaCarregada ? round((float) ($this->total_consumido ?? 0), 4) : null;

        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'numero_lote' => $this->numero_lote,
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
            ] : null),
            'procedencia' => $this->procedencia,
            'documento_fiscal' => $this->documento_fiscal,
            'chave_nfe' => $this->chave_nfe,
            'quantidade_recebida' => Decimal::quantidade($recebido),
            'custo_unitario' => $this->when((bool) $request->user()?->can('ver-custos'), fn () => $this->custo_unitario),
            'data_recebimento' => $this->data_recebimento?->toDateString(),
            'data_validade' => $this->data_validade?->toDateString(),
            'observacoes' => $this->observacoes,
            'registrado_por' => $this->whenLoaded('usuario', fn () => $this->usuario?->name),
            'criado_em' => $this->created_at?->toIso8601String(),
            'acoes' => $this->acoesPermitidas($request, temEtiqueta: true),

            'quantidade_consumida' => Decimal::quantidade($consumido),
            'saldo' => $this->when(
                $consumido !== null,
                fn () => $recebido === null ? null : Decimal::quantidade(round($recebido - $consumido, 4)),
            ),
            'total_lotes_atendidos' => $this->whenCounted('consumos'),
        ];
    }
}
