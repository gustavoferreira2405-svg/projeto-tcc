<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Limites de entrada, em um lugar so.
 *
 * Existem por dois motivos distintos, e vale separa-los:
 *
 * INTEGRIDADE NUMERICA. lote_materias_primas.custo_total e numeric(14,2), que
 * comporta ate 999.999.999.999,99. Esse valor e DERIVADO de quantidade x
 * preco, entao validar cada fator isoladamente contra o limite da coluna nao
 * basta: 10^10 x 10^10 = 10^20 passa nas duas validacoes e estoura o banco no
 * INSERT, devolvendo 500. Os tetos abaixo garantem que o produto cabe —
 * QUANTIDADE_MAXIMA x VALOR_MAXIMO = 999.998.000.000,00, com folga.
 *
 * PLAUSIBILIDADE OPERACIONAL. Uma agroindustria de pequeno porte nao produz um
 * lote de um bilhao de quilos nem registra producao do ano 1500. Datas soltas
 * tambem quebram o painel: uma serie diaria de 1500 a 2500 geraria centenas de
 * milhares de pontos. Recusar o absurdo na entrada e mais barato que tratar
 * suas consequencias em cada consulta.
 */
final class Limites
{
    // ------------------------------------------------------------ Numeros

    /** Quantidade produzida, consumida ou recebida. ~1 milhao de kg/L/un. */
    public const QUANTIDADE_MAXIMA = 999999.9999;

    /** Menor valor que a coluna numeric(14,4) representa. Abaixo disso vira 0. */
    public const QUANTIDADE_MINIMA = 0.0001;

    /** Preco por unidade. R$ 1 milhao por kg ja e absurdo com folga. */
    public const VALOR_MAXIMO = 999999.9999;

    // ------------------------------------------------------------- Textos

    public const NOME_MAXIMO = 150;

    public const TEXTO_LONGO_MAXIMO = 2000;

    public const PROCEDENCIA_MAXIMA = 200;

    public const NUMERO_LOTE_MAXIMO = 60;

    public const DOCUMENTO_MAXIMO = 20;

    /** Termo de busca. Acima disso e ataque ou engano — o ILIKE nao ganha nada. */
    public const BUSCA_MAXIMA = 100;

    // -------------------------------------------------------------- Datas

    /**
     * Ate quanto tempo atras se aceita registrar producao ou recebimento.
     *
     * Cinco anos cobre com folga a regularizacao de historico que uma
     * implantacao de sistema exige, sem admitir data digitada errada por um
     * digito no ano (2026 -> 1026).
     */
    public const ANOS_RETROATIVOS = 5;

    /** Validade maxima. Nenhum alimento processado passa disso. */
    public const ANOS_DE_VALIDADE = 20;

    public static function dataMinima(): string
    {
        return Carbon::today()->subYears(self::ANOS_RETROATIVOS)->toDateString();
    }

    public static function dataMaxima(): string
    {
        return Carbon::today()->addYears(self::ANOS_DE_VALIDADE)->toDateString();
    }

    /**
     * Os mesmos limites, para a interface espelhar nos atributos min/max dos
     * campos. O navegador barra antes do envio; o FormRequest continua sendo
     * quem decide.
     *
     * @return array<string, mixed>
     */
    public static function paraInterface(): array
    {
        return [
            'quantidade_maxima' => self::QUANTIDADE_MAXIMA,
            'quantidade_minima' => self::QUANTIDADE_MINIMA,
            'valor_maximo' => self::VALOR_MAXIMO,
            'nome_maximo' => self::NOME_MAXIMO,
            'texto_longo_maximo' => self::TEXTO_LONGO_MAXIMO,
            'procedencia_maxima' => self::PROCEDENCIA_MAXIMA,
            'numero_lote_maximo' => self::NUMERO_LOTE_MAXIMO,
            'documento_maximo' => self::DOCUMENTO_MAXIMO,
            'busca_maxima' => self::BUSCA_MAXIMA,
            'data_minima' => self::dataMinima(),
            'data_maxima' => self::dataMaxima(),
            'hoje' => Carbon::today()->toDateString(),
        ];
    }
}
