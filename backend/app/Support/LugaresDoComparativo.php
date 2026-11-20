<?php

namespace App\Support;

final class LugaresDoComparativo
{
    public const INDICADORES = [
        'volume_produzido', 'consumo_materia_prima', 'rendimento_pct', 'desperdicio_pct',
        'custo_materia_prima', 'custo_unitario_medio',
    ];

    public const ORDENAR_POR_PADRAO = 'custo_materia_prima';

    public const SOMAVEIS = [
        'quantidade_lotes', 'volume_produzido', 'consumo_materia_prima', 'materia_prima_principal', 'custo_materia_prima',
    ];

    /**
     * @param  list<array{rotulo: string, unidade_medida: ?string, destaque: bool, tem_lote: bool, custo: float, saiu_quantidade: float, saiu_reais: float}>  $produtos
     * @return array{escolhidos: list<array<string, mixed>>, resto: list<array<string, mixed>>, total_itens: int, medida: ?string, unidade_da_medida: ?string, destacados: int}
     */
    public static function escolher(array $produtos, int $lugares): array
    {
        $destacados = array_values(array_filter($produtos, fn (array $produto) => $produto['destaque']));
        $candidatos = array_values(array_filter($produtos, fn (array $produto) => ! $produto['destaque'] && $produto['tem_lote']));

        $unidades = array_values(array_unique(array_column($candidatos, 'unidade_medida')));
        $medida = match (true) {
            $candidatos === [] => null,
            count($unidades) === 1 => 'quantidade',
            default => 'reais_de_materia_prima',
        };
        $saiu = $medida === 'quantidade' ? 'saiu_quantidade' : 'saiu_reais';

        usort($candidatos, fn (array $a, array $b) => [$b[$saiu], $b['custo'], self::nome($a)] <=> [$a[$saiu], $a['custo'], self::nome($b)]);

        $livres = max(0, $lugares - count($destacados));

        return [
            'escolhidos' => [...array_slice($destacados, 0, $lugares), ...array_slice($candidatos, 0, $livres)],
            'resto' => [...array_slice($destacados, $lugares), ...array_slice($candidatos, $livres)],
            'total_itens' => count($destacados) + count($candidatos),
            'medida' => $medida,
            'unidade_da_medida' => $medida === 'quantidade' ? $unidades[0] : null,
            'destacados' => count($destacados),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     * @return array{escolhidos: list<array<string, mixed>>, resto: list<array<string, mixed>>, total_itens: int}
     */
    public static function maiores(array $itens, string $ordenarPor, int $lugares): array
    {
        $ordenados = self::ordenar($itens, $ordenarPor);

        return [
            'escolhidos' => array_slice($ordenados, 0, $lugares),
            'resto' => array_slice($ordenados, $lugares),
            'total_itens' => count($itens),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     * @return list<array<string, mixed>>
     */
    public static function ordenar(array $itens, string $ordenarPor): array
    {
        usort($itens, function (array $a, array $b) use ($ordenarPor) {
            $valorA = $a[$ordenarPor] ?? null;
            $valorB = $b[$ordenarPor] ?? null;

            if ($valorA === null xor $valorB === null) {
                return $valorA === null ? 1 : -1;
            }

            if ($valorA !== null && (float) $valorA !== (float) $valorB) {
                return (float) $valorB <=> (float) $valorA;
            }

            return [(float) ($b['custo_materia_prima'] ?? 0), self::nome($a)] <=> [(float) ($a['custo_materia_prima'] ?? 0), self::nome($b)];
        });

        return $itens;
    }

    /** @param  array<string, mixed>  $item */
    private static function nome(array $item): string
    {
        return mb_strtolower((string) $item['rotulo']);
    }
}
