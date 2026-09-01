<?php

namespace App\Enums;

/**
 * Tipos aceitos em lote_custos — todos de natureza ATRIBUIDA.
 *
 * Sao valores que o gestor informa ao registrar o lote, e nao grandezas que o
 * sistema mede. Despesas como energia e agua sao apuradas em base mensal;
 * imputa-las a um lote especifico depende de um criterio de rateio que cabe ao
 * gestor. O sistema registra o valor informado sem arbitrar esse criterio, e a
 * interface deixa explicito que esta parcela e atribuida, nao medida.
 *
 * O custo APURADO (medido) e o da materia-prima, que vive em
 * lote_materias_primas e sai de quantidade x preco pago.
 *
 * NAO existe um caso 'materia_prima' aqui: esse custo entra exclusivamente por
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
