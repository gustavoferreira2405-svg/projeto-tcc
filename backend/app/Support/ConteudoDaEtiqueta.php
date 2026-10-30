<?php

namespace App\Support;

use App\Services\CodigoRecebimentoService;

final class ConteudoDaEtiqueta
{
    public const MARCA = 'GPROD';

    public const VERSAO = 1;

    public const RECEBIMENTO = 'recebimento';

    public const LOTE = 'lote';

    public const TAMANHO_MAXIMO = 200;

    private const SEPARADORES = '/[\s\p{Pd}]+/u';

    public static function montar(int $empresaId, string $codigo): string
    {
        return self::MARCA.self::VERSAO.':'.$empresaId.':'.$codigo;
    }

    /** @return array{empresa_id: ?int, codigo: string, tipo: string}|null */
    public static function interpretar(string $texto): ?array
    {
        $limpo = strtoupper((string) preg_replace(self::SEPARADORES, '', $texto));
        $padrao = '/^(?:'.self::MARCA.self::VERSAO.':([1-9]\d{0,9}):)?([A-Z]{3})(\d{8})(\d{3})$/';

        if (preg_match($padrao, $limpo, $partes) !== 1) {
            return null;
        }

        return [
            'empresa_id' => $partes[1] === '' ? null : (int) $partes[1],
            'codigo' => "{$partes[2]}-{$partes[3]}-{$partes[4]}",
            'tipo' => $partes[2] === CodigoRecebimentoService::PREFIXO ? self::RECEBIMENTO : self::LOTE,
        ];
    }
}
