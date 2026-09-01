<?php

namespace App\Http\Resources;

use App\Models\Lote;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lote
 *
 * Uma linha do comparativo de custos. A soma vem de subconsulta
 * (soma_materia_prima), entao nao ha carregamento das linhas de cada lote para
 * montar a listagem.
 */
class LoteCustoResumoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $custoMateriaPrima = round((float) ($this->soma_materia_prima ?? 0), 2);
        $quantidade = (float) $this->quantidade_produzida;

        return [
            'id' => $this->id,
            'codigo_lote' => $this->codigo_lote,
            'produto' => $this->whenLoaded('produto', fn () => [
                'id' => $this->produto->id,
                'nome' => $this->produto->nome,
            ]),
            'data_fabricacao' => $this->data_fabricacao?->toDateString(),
            'quantidade_produzida' => $this->quantidade_produzida,
            'unidade_medida' => $this->unidade_medida,
            'custo_materia_prima' => Decimal::dinheiro($custoMateriaPrima),
            'custo_unitario' => $quantidade > 0
                ? Decimal::custoUnitario($custoMateriaPrima / $quantidade)
                : null,
        ];
    }
}
