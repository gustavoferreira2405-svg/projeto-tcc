<?php

namespace App\Support;

class Decimal
{
    public static function dinheiro(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 2);
    }

    public static function quantidade(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 4);
    }

    public static function percentual(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 2);
    }

    public static function custoUnitario(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 4);
    }

    public static function formatar(int|float|string|null $valor, int $casas): ?string
    {
        if ($valor === null) {
            return null;
        }

        return number_format((float) $valor, $casas, '.', '');
    }
}
