<?php

namespace App\Http\Resources;

use App\Models\Lote;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lote
 *
 * Uma linha do comparativo de custos. As somas vem de subconsulta
 * (soma_materia_prima, soma_outros_custos), entao nao ha carregamento das
 * linhas de cada lote para montar a listagem.
 */
class LoteCustoResumoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $custoMateriaPrima = round((float) ($this->soma_materia_prima ?? 0), 2);
        $custoOutros = round((float) ($this->soma_outros_custos ?? 0), 2);
        $custoTotal = round($custoMateriaPrima + $custoOutros, 2);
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
            'custo_outros' => Decimal::dinheiro($custoOutros),
            'custo_total' => Decimal::dinheiro($custoTotal),
            'custo_unitario' => $quantidade > 0
                ? Decimal::custoUnitario($custoTotal / $quantidade)
                : null,
            // Quanto do custo do lote e materia-prima. E o numero que mostra
            // onde o gestor deve mexer para reduzir o custo.
            'participacao_materia_prima_pct' => $custoTotal > 0
                ? Decimal::percentual($custoMateriaPrima / $custoTotal * 100)
                : null,
        ];
    }
}
