<?php

namespace App\Http\Resources;

use App\Models\Lote;
use App\Services\CustoService;
use App\Services\IndicadorService;
use App\Support\Decimal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Lote
 *
 * Repare que custos e indicadores aparecem no JSON mas nao existem no banco:
 * sao derivados aqui, a cada consulta, a partir das linhas do lote. E o ponto
 * onde a regra de ouro fica visivel no contrato da API.
 */
class LoteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_lote' => $this->codigo_lote,
            'produto_id' => $this->produto_id,
            'produto' => $this->whenLoaded('produto', fn () => [
                'id' => $this->produto->id,
                'nome' => $this->produto->nome,
                'unidade_medida' => $this->produto->unidade_medida,
            ]),
            'quantidade_produzida' => $this->quantidade_produzida,
            'unidade_medida' => $this->unidade_medida,
            'data_fabricacao' => $this->data_fabricacao?->toDateString(),
            'data_validade' => $this->data_validade?->toDateString(),
            'observacoes' => $this->observacoes,
            'registrado_por' => $this->whenLoaded('usuario', fn () => [
                'id' => $this->usuario->id,
                'nome' => $this->usuario->name,
            ]),
            'criado_em' => $this->created_at?->toIso8601String(),

            'materias_primas' => LoteMateriaPrimaResource::collection(
                $this->whenLoaded('materiasPrimas')
            ),
            'custos' => LoteCustoResource::collection($this->whenLoaded('custos')),

            // --------------------------------------------------- Derivados
            // Nao sao colunas: sao calculados a partir das linhas acima.
            // So aparecem quando as relacoes estao carregadas, para nao
            // disparar consulta extra por item numa listagem.
            $this->mergeWhen(
                $this->relationLoaded('materiasPrimas') && $this->relationLoaded('custos'),
                fn () => ['custos_calculados' => $this->custosCalculados()],
            ),
            $this->mergeWhen(
                $this->relationLoaded('materiasPrimas'),
                fn () => ['indicadores' => $this->indicadoresCalculados()],
            ),
        ];
    }

    /** @return array<string, mixed> */
    private function custosCalculados(): array
    {
        $custos = app(CustoService::class)->paraLote($this->resource);

        return [
            'custo_materia_prima' => Decimal::dinheiro($custos['custo_materia_prima']),
            'custo_por_tipo' => Decimal::mapaDeDinheiro($custos['custo_por_tipo']),
            'custo_outros' => Decimal::dinheiro($custos['custo_outros']),
            'custo_total' => Decimal::dinheiro($custos['custo_total']),
            'custo_unitario' => Decimal::custoUnitario($custos['custo_unitario']),
        ];
    }

    /** @return array<string, mixed> */
    private function indicadoresCalculados(): array
    {
        $indicadores = app(IndicadorService::class)->doLote($this->resource);

        return [
            'quantidade_produzida' => Decimal::quantidade($indicadores['quantidade_produzida']),
            'materia_prima_principal' => Decimal::quantidade($indicadores['materia_prima_principal']),
            'consumo_materia_prima' => Decimal::quantidade($indicadores['consumo_materia_prima']),
            'rendimento_pct' => Decimal::percentual($indicadores['rendimento_pct']),
            'desperdicio_pct' => Decimal::percentual($indicadores['desperdicio_pct']),
        ];
    }
}
