<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\InformaAcoes;
use App\Models\Produto;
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

            'total_lotes' => $this->whenCounted('lotes'),
            'criado_em' => $this->created_at?->toIso8601String(),
            'acoes' => $this->acoesPermitidas($request, podeSerExcluido: $semHistorico),
        ];
    }
}
