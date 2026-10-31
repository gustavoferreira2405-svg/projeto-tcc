<?php

namespace App\Support;

use Illuminate\Support\Carbon;

final class Limites
{
    public const QUANTIDADE_MAXIMA = 999999.9999;

    public const QUANTIDADE_MINIMA = 0.0001;

    public const VALOR_MAXIMO = 999999.9999;

    public const NOME_MAXIMO = 150;

    public const TEXTO_LONGO_MAXIMO = 2000;

    public const PROCEDENCIA_MAXIMA = 200;

    public const NUMERO_LOTE_MAXIMO = 60;

    public const DOCUMENTO_MAXIMO = 20;

    public const DOCUMENTO_FISCAL_MAXIMO = 60;

    public const BUSCA_MAXIMA = 100;

    public const ANOS_RETROATIVOS = 5;

    public const ANOS_DE_VALIDADE = 20;

    public static function hoje(): Carbon
    {
        return Carbon::parse(Carbon::now(config('acesso.fuso'))->toDateString());
    }

    public static function dataMinima(): string
    {
        return self::hoje()->subYears(self::ANOS_RETROATIVOS)->toDateString();
    }

    public static function dataMaxima(): string
    {
        return self::hoje()->addYears(self::ANOS_DE_VALIDADE)->toDateString();
    }

    /** @return array<string, mixed> */
    public static function paraInterface(): array
    {
        return [
            'quantidade_maxima' => self::QUANTIDADE_MAXIMA,
            'quantidade_minima' => self::QUANTIDADE_MINIMA,
            'valor_maximo' => self::VALOR_MAXIMO,
            'nome_maximo' => self::NOME_MAXIMO,
            'texto_longo_maximo' => self::TEXTO_LONGO_MAXIMO,
            'procedencia_maxima' => self::PROCEDENCIA_MAXIMA,
            'numero_lote_maximo' => self::NUMERO_LOTE_MAXIMO,
            'documento_maximo' => self::DOCUMENTO_MAXIMO,
            'documento_fiscal_maximo' => self::DOCUMENTO_FISCAL_MAXIMO,
            'busca_maxima' => self::BUSCA_MAXIMA,
            'data_minima' => self::dataMinima(),
            'data_maxima' => self::dataMaxima(),
            'hoje' => self::hoje()->toDateString(),
            'fuso' => config('acesso.fuso'),
        ];
    }
}
