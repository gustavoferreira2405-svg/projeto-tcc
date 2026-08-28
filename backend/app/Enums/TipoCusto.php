<?php

namespace App\Enums;

/**
 * Tipos aceitos em lote_custos.
 *
 * NAO existe um caso 'materia_prima': esse custo entra exclusivamente por
 * lote_materias_primas.custo_total. Ver docs/indicadores.md, indicador 5.
 */
enum TipoCusto: string
{
    case MaoDeObra = 'mao_de_obra';
    case Indireto = 'indireto';
    case Outro = 'outro';

    public function rotulo(): string
    {
        return match ($this) {
            self::MaoDeObra => 'Mão de obra',
            self::Indireto => 'Custo indireto',
            self::Outro => 'Outro',
        };
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
