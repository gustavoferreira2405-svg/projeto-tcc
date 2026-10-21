<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\InformaAcoes;
use App\Models\MateriaPrima;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MateriaPrima */
class MateriaPrimaResource extends JsonResource
{
    use InformaAcoes;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $semHistorico = $this->contagem('recebimentos_count', fn () => $this->recebimentos()->count()) === 0;

        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'unidade_medida' => $this->unidade_medida,
            'custo_unitario_referencia' => $this->when((bool) $request->user()?->can('ver-custos'), fn () => $this->custo_unitario_referencia),
            'estoque_minimo' => $this->estoque_minimo,
            'ativo' => $this->ativo,
            'total_consumos' => $this->whenCounted('consumos'),
            'criado_em' => $this->created_at?->toIso8601String(),
            'acoes' => $this->acoesPermitidas($request, podeSerExcluido: $semHistorico),
        ];
    }
}
