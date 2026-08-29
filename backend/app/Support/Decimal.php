<?php

namespace App\Support;

/**
 * Serializacao de decimais na API.
 *
 * Os casts do Eloquent ja devolvem colunas decimais como string ("1710.00"),
 * pelo motivo declarado em docs/api.md: em JavaScript, 1710.00 e 2053.35
 * viram floats de precisao binaria e somas de moeda acumulam residuo.
 *
 * Valores DERIVADOS (custo total, custo unitario, rendimento) sao calculados
 * como float no PHP e precisam passar por aqui antes de ir para o JSON, senao
 * a mesma resposta misturaria "1710.00" e 1710 para grandezas do mesmo tipo.
 */
class Decimal
{
    /** Valor monetario: 2 casas. */
    public static function dinheiro(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 2);
    }

    /** Quantidade produzida ou consumida: 4 casas, como no banco. */
    public static function quantidade(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 4);
    }

    /** Percentual (rendimento, desperdicio): 2 casas. */
    public static function percentual(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 2);
    }

    /**
     * Custo por unidade: 4 casas. Duas nao bastam — um insumo de R$ 0,0045
     * por unidade viraria R$ 0,00.
     */
    public static function custoUnitario(int|float|string|null $valor): ?string
    {
        return self::formatar($valor, 4);
    }

    /** null continua null: "sem valor" e diferente de "zero". */
    public static function formatar(int|float|string|null $valor, int $casas): ?string
    {
        if ($valor === null) {
            return null;
        }

        return number_format((float) $valor, $casas, '.', '');
    }

    /**
     * @param  array<string, int|float|null>  $valores
     * @return array<string, string|null>
     */
    public static function mapaDeDinheiro(array $valores): array
    {
        return array_map(fn ($valor) => self::dinheiro($valor), $valores);
    }
}
