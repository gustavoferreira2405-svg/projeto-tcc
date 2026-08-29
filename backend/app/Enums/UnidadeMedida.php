<?php

namespace App\Enums;

/**
 * Unidades de medida aceitas em produtos e materias-primas.
 *
 * A lista e controlada de proposito. Texto livre permitiria "kg", "Kg" e "KG"
 * convivendo no mesmo banco, o que fragmentaria os relatorios e tornaria o
 * rendimento (que compara a unidade do produto com a da materia-prima
 * principal) impossivel de calcular com seguranca.
 */
enum UnidadeMedida: string
{
    case Quilograma = 'kg';
    case Grama = 'g';
    case Tonelada = 't';
    case Litro = 'L';
    case Mililitro = 'mL';
    case Unidade = 'un';
    case Caixa = 'cx';
    case Saca = 'sc';
    case Duzia = 'dz';

    public function rotulo(): string
    {
        return match ($this) {
            self::Quilograma => 'Quilograma (kg)',
            self::Grama => 'Grama (g)',
            self::Tonelada => 'Tonelada (t)',
            self::Litro => 'Litro (L)',
            self::Mililitro => 'Mililitro (mL)',
            self::Unidade => 'Unidade (un)',
            self::Caixa => 'Caixa (cx)',
            self::Saca => 'Saca (sc)',
            self::Duzia => 'Duzia (dz)',
        };
    }

    /** @return array<int, string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<int, array{valor: string, rotulo: string}> */
    public static function paraSelecao(): array
    {
        return array_map(
            fn (self $unidade) => ['valor' => $unidade->value, 'rotulo' => $unidade->rotulo()],
            self::cases(),
        );
    }
}
