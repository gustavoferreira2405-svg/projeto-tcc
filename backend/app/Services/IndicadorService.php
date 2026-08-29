<?php

namespace App\Services;

use App\Models\Lote;

/**
 * Deriva os indicadores de produtividade. Nenhum valor e armazenado.
 *
 * Rendimento e desperdicio usam a materia-prima marcada como PRINCIPAL, e nao
 * a soma de todas as matérias-primas do lote: somar 600 kg de manga com 2 kg de
 * acido citrico e 380 embalagens produziria um numero sem significado fisico.
 * Ver docs/indicadores.md, indicadores 3 e 4.
 */
class IndicadorService
{
    /**
     * @return array{
     *     quantidade_produzida: float,
     *     materia_prima_principal: float|null,
     *     consumo_materia_prima: float,
     *     rendimento_pct: float|null,
     *     desperdicio_pct: float|null
     * }
     */
    public function doLote(Lote $lote): array
    {
        $lote->loadMissing('materiasPrimas');

        $quantidadeProduzida = (float) $lote->quantidade_produzida;
        $principal = $lote->materiasPrimas->firstWhere('principal', true);
        $quantidadePrincipal = $principal ? (float) $principal->quantidade_utilizada : null;

        return [
            'quantidade_produzida' => $quantidadeProduzida,
            'materia_prima_principal' => $quantidadePrincipal,
            // Soma bruta de todas as MPs: o indicador 2 (consumo) e um
            // somatorio de consumo, nao uma razao — misturar unidades aqui
            // nao distorce nada, porque nada e dividido.
            'consumo_materia_prima' => round(
                $lote->materiasPrimas->sum(fn ($mp) => (float) $mp->quantidade_utilizada),
                4
            ),
            ...$this->rendimentoEDesperdicio($quantidadeProduzida, $quantidadePrincipal),
        ];
    }

    /**
     * @return array{rendimento_pct: float|null, desperdicio_pct: float|null}
     */
    public function rendimentoEDesperdicio(float $produzido, ?float $materiaPrimaPrincipal): array
    {
        // Sem MP principal (ou com quantidade zero) o indicador nao existe.
        // Devolver null e mais honesto do que devolver 0: a interface mostra
        // "—" em vez de sugerir que o rendimento foi nulo.
        if ($materiaPrimaPrincipal === null || $materiaPrimaPrincipal <= 0) {
            return ['rendimento_pct' => null, 'desperdicio_pct' => null];
        }

        $rendimento = round($produzido / $materiaPrimaPrincipal * 100, 2);

        return [
            'rendimento_pct' => $rendimento,
            // Derivado do rendimento ja arredondado, e nao da formula crua.
            // Arredondar os dois em separado produziria somas como
            // 61,44% + 38,57% = 100,01%, que o gestor leria como erro.
            'desperdicio_pct' => round(100 - $rendimento, 2),
        ];
    }
}
