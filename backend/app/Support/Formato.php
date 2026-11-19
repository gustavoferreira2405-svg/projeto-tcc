<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class Formato
{
    public static function numero(float $valor, int $casas = 4): string
    {
        return rtrim(rtrim(number_format($valor, $casas, ',', '.'), '0'), ',');
    }

    public static function data(CarbonInterface|string|null $data): string
    {
        if ($data === null || $data === '') {
            return '';
        }

        return ($data instanceof CarbonInterface ? $data : Carbon::parse($data))->format('d/m/Y');
    }

    public static function quantidade(float|string|null $valor, ?string $unidade = null, int $casas = 4): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return trim(self::numero((float) $valor, $casas).' '.($unidade ?? ''));
    }

    public static function dinheiro(float|string|null $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return 'R$ '.number_format((float) $valor, 2, ',', '.');
    }

    public static function dinheiroPorUnidade(float|string|null $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        $numero = (float) $valor;
        $casas = 2;

        while ($casas < 4 && round($numero, $casas) !== round($numero, 4)) {
            $casas++;
        }

        return 'R$ '.number_format($numero, $casas, ',', '.');
    }

    public static function percentual(float|string|null $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return number_format((float) $valor, 2, ',', '.').'%';
    }

    public static function percentualCurto(float|int|string $valor): string
    {
        $numero = (float) $valor;

        return self::numero(round($numero, abs($numero) < 10 ? 1 : 0), 1).'%';
    }

    public static function dias(float|int|string $valor): string
    {
        $dias = (int) round((float) $valor);

        return $dias === 1 ? '1 dia' : number_format($dias, 0, ',', '.').' dias';
    }
}
