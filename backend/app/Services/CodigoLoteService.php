<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Produto;
use Carbon\CarbonInterface;

/**
 * Gera a identificacao unica do lote no formato {SIGLA}-{AAAAMMDD}-{NNN},
 * com sequencial diario por produto. Ex.: POL-20260828-001.
 *
 * A unicidade real e garantida pelo indice unique em lotes.codigo_lote;
 * este servico apenas propoe o proximo codigo livre. Quem persiste o lote
 * deve tratar a colisao de escrita concorrente com nova tentativa.
 */
class CodigoLoteService
{
    private const SEQUENCIAL_MAXIMO = 999;

    public function gerar(Produto $produto, CarbonInterface $data): string
    {
        $prefixo = $produto->sigla().'-'.$data->format('Ymd');

        $ultimo = Lote::withTrashed()
            ->where('codigo_lote', 'like', $prefixo.'-%')
            ->orderByDesc('codigo_lote')
            ->value('codigo_lote');

        $sequencial = $ultimo === null
            ? 1
            : ((int) substr($ultimo, -3)) + 1;

        if ($sequencial > self::SEQUENCIAL_MAXIMO) {
            throw new \RuntimeException(
                "Limite de lotes diarios atingido para o produto {$produto->nome} em {$data->format('d/m/Y')}."
            );
        }

        return sprintf('%s-%03d', $prefixo, $sequencial);
    }
}
