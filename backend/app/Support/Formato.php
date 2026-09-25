<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class Formato
{
    public static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 4, ',', '.'), '0'), ',');
    }

    public static function data(?CarbonInterface $data): string
    {
        return $data?->format('d/m/Y') ?? '';
    }
}
