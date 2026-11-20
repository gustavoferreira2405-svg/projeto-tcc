<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\InformaAcoes;
use App\Models\Produto;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Produto */
class ProdutoResource extends JsonResource
{
    use InformaAcoes;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $semHistorico = $this->contagem('lotes_no_historico', fn () => $this->lotes()->withTrashed()->count()) === 0;

        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'unidade_medida' => $this->unidade_medida,
            'descricao' => $this->descricao,
            'ativo' => $this->ativo,
            'destaque' => $this->destaque,
            'saiu_recente' => $this->whenHas('saiu_recente', fn (array $saiu) => [
                'quantidade' => Decimal::quantidade($saiu['quantidade']),
                'expedicoes' => $saiu['expedicoes'],
            ]),

            'total_lotes' => $this->whenCounted('lotes'),
            'criado_em' => $this->created_at?->toIso8601String(),
            'acoes' => $this->acoesPermitidas($request, podeSerExcluido: $semHistorico),
        ];
    }
}
