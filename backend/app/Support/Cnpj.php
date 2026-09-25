<?php

namespace App\Support;

final class Cnpj
{
    private const PESOS_PRIMEIRO_DIGITO = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    private const PESOS_SEGUNDO_DIGITO = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2];

    public static function limpar(?string $valor): string
    {
        return strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $valor) ?? '');
    }

    public static function valido(?string $valor): bool
    {
        $cnpj = self::limpar($valor);

        if (! preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $cnpj)) {
            return false;
        }

        if (preg_match('/^(.)\1{13}$/', $cnpj)) {
            return false;
        }

        $base = substr($cnpj, 0, 12);
        $primeiro = self::digito($base, self::PESOS_PRIMEIRO_DIGITO);
        $segundo = self::digito($base.$primeiro, self::PESOS_SEGUNDO_DIGITO);

        return substr($cnpj, 12, 2) === $primeiro.$segundo;
    }

    public static function formatar(?string $valor): string
    {
        $cnpj = self::limpar($valor);

        if (strlen($cnpj) !== 14) {
            return (string) $valor;
        }

        return sprintf(
            '%s.%s.%s/%s-%s',
            substr($cnpj, 0, 2),
            substr($cnpj, 2, 3),
            substr($cnpj, 5, 3),
            substr($cnpj, 8, 4),
            substr($cnpj, 12, 2),
        );
    }

    public static function gerar(): string
    {
        $raiz = '';

        for ($i = 0; $i < 8; $i++) {
            $raiz .= (string) random_int(0, 9);
        }

        return self::completar($raiz.'0001');
    }

    public static function completar(string $base): string
    {
        $base = substr(self::limpar($base), 0, 12);
        $primeiro = self::digito($base, self::PESOS_PRIMEIRO_DIGITO);
        $segundo = self::digito($base.$primeiro, self::PESOS_SEGUNDO_DIGITO);

        return $base.$primeiro.$segundo;
    }

    /** @param  array<int, int>  $pesos */
    private static function digito(string $base, array $pesos): int
    {
        $soma = 0;

        foreach (str_split($base) as $indice => $caractere) {
            $soma += (ord($caractere) - 48) * $pesos[$indice];
        }

        $resto = $soma % 11;

        return $resto < 2 ? 0 : 11 - $resto;
    }
}
