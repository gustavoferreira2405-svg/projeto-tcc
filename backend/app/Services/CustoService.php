<?php

namespace App\Services;

use App\Enums\TipoCusto;
use App\Models\Lote;

/**
 * Deriva os custos de um lote. Nada aqui e armazenado: os valores sao
 * recalculados a cada consulta a partir de lote_materias_primas e lote_custos.
 *
 * O custo de materia-prima entra EXCLUSIVAMENTE por lote_materias_primas.
 * O enum TipoCusto nao tem o caso 'materia_prima' justamente para que nao
 * exista caminho de dupla contagem. Ver docs/indicadores.md, indicador 5.
 */
class CustoService
{
    /**
     * @return array{
     *     custo_materia_prima: float,
     *     custo_por_tipo: array<string, float>,
     *     custo_outros: float,
     *     custo_total: float,
     *     custo_unitario: float|null
     * }
     */
    public function paraLote(Lote $lote): array
    {
        $lote->loadMissing(['materiasPrimas', 'custos']);

        $custoMateriaPrima = round(
            $lote->materiasPrimas->sum(fn ($mp) => (float) $mp->custo_total),
            2
        );

        // Todos os tipos aparecem, mesmo zerados: a interface monta a
        // composicao do custo sem precisar saber quais tipos existem.
        $custoPorTipo = [];
        foreach (TipoCusto::cases() as $tipo) {
            $custoPorTipo[$tipo->value] = round(
                $lote->custos->where('tipo', $tipo)->sum(fn ($c) => (float) $c->valor),
                2
            );
        }

        $custoOutros = round(array_sum($custoPorTipo), 2);
        $custoTotal = round($custoMateriaPrima + $custoOutros, 2);

        $quantidadeProduzida = (float) $lote->quantidade_produzida;

        return [
            'custo_materia_prima' => $custoMateriaPrima,
            'custo_por_tipo' => $custoPorTipo,
            'custo_outros' => $custoOutros,
            'custo_total' => $custoTotal,
            // 4 casas, e nao 2: um insumo de R$ 0,0045 por unidade viraria
            // R$ 0,00 e o custo unitario perderia o sentido.
            'custo_unitario' => $quantidadeProduzida > 0
                ? round($custoTotal / $quantidadeProduzida, 4)
                : null,
        ];
    }

    /** Custo total de um lote, sem a composicao. Atalho para agregacoes. */
    public function totalDoLote(Lote $lote): float
    {
        return $this->paraLote($lote)['custo_total'];
    }
}
