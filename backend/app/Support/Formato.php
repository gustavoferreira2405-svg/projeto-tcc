<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class Formato
{
    public static function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 4, ',', '.'), '0'), ',');
    }

    public static function data(CarbonInterface|string|null $data): string
    {
        if ($data === null || $data === '') {
            return '';
        }

        return ($data instanceof CarbonInterface ? $data : Carbon::parse($data))->format('d/m/Y');
    }

    public static function quantidade(float|string|null $valor, ?string $unidade = null): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return trim(self::numero((float) $valor).' '.($unidade ?? ''));
    }
}
