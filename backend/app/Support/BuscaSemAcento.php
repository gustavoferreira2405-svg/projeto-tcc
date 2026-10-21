<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

final class BuscaSemAcento
{
    private const PALAVRAS_MAXIMAS = 6;

    /** @return list<string> */
    public static function palavras(?string $termo): array
    {
        $termo = trim((string) $termo);

        if ($termo === '') {
            return [];
        }

        $palavras = preg_split('/\s+/u', mb_substr($termo, 0, Limites::BUSCA_MAXIMA)) ?: [];

        return array_slice(array_values(array_unique($palavras)), 0, self::PALAVRAS_MAXIMAS);
    }

    public static function contem(string $palavra): string
    {
        return '%'.self::escapar($palavra).'%';
    }

    public static function comecaPor(string $palavra): string
    {
        return self::escapar($palavra).'%';
    }

    /** @param  list<string>  $colunas */
    public static function aplicar(Builder $consulta, array $colunas, ?string $termo): Builder
    {
        foreach (self::palavras($termo) as $palavra) {
            $padrao = self::contem($palavra);

            $consulta->where(function (Builder $grupo) use ($colunas, $padrao) {
                foreach ($colunas as $coluna) {
                    if (str_contains($coluna, '.')) {
                        [$relacao, $campo] = explode('.', $coluna, 2);
                        $grupo->orWhereHas($relacao, fn (Builder $relacionado) => $relacionado->whereRaw(
                            self::condicao($relacionado->qualifyColumn($campo)),
                            [$padrao],
                        ));
                    } else {
                        $grupo->orWhereRaw(self::condicao($grupo->qualifyColumn($coluna)), [$padrao]);
                    }
                }
            });
        }

        return $consulta;
    }

    public static function ordenarPeloInicio(Builder $consulta, string $coluna, ?string $termo): Builder
    {
        $palavras = self::palavras($termo);

        if ($palavras !== []) {
            $consulta->orderByRaw(
                self::condicao($consulta->qualifyColumn($coluna)).' desc',
                [self::comecaPor($palavras[0])],
            );
        }

        return $consulta;
    }

    private static function condicao(string $coluna): string
    {
        return "sem_acento({$coluna}) ilike sem_acento(?)";
    }

    private static function escapar(string $palavra): string
    {
        return addcslashes($palavra, '\\%_');
    }
}
