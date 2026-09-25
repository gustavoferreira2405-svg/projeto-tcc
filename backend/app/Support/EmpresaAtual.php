<?php

namespace App\Support;

use App\Models\Empresa;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

final class EmpresaAtual
{
    private static ?int $emUso = null;

    public static function id(): ?int
    {
        if (self::$emUso !== null) {
            return self::$emUso;
        }

        return Auth::user()?->empresa_id;
    }

    public static function definida(): bool
    {
        return self::$emUso !== null || Auth::user() !== null;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $operacao
     * @return T
     */
    public static function usar(Empresa|int $empresa, callable $operacao): mixed
    {
        $anterior = self::$emUso;
        self::$emUso = $empresa instanceof Empresa ? $empresa->id : $empresa;

        try {
            return $operacao();
        } finally {
            self::$emUso = $anterior;
        }
    }

    public static function existe(string $tabela, string $coluna = 'id'): Exists
    {
        return Rule::exists($tabela, $coluna)->where('empresa_id', self::id());
    }

    public static function unico(string $tabela, string $coluna): Unique
    {
        return Rule::unique($tabela, $coluna)->where('empresa_id', self::id());
    }
}
