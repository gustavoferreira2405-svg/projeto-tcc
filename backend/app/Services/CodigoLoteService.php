<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Produto;
use Carbon\CarbonInterface;

class CodigoLoteService
{
    private const SEQUENCIAL_MAXIMO = 999;

    public function gerar(Produto $produto, CarbonInterface $data): string
    {
        $prefixo = $produto->sigla().'-'.$data->format('Ymd');

        $ultimo = Lote::withTrashed()
            ->where('lotes.empresa_id', $produto->empresa_id)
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
