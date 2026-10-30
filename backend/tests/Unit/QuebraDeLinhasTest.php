<?php

namespace Tests\Unit;

use App\Support\QuebraDeLinhas;
use Dompdf\Dompdf;
use Dompdf\Options;
use PHPUnit\Framework\TestCase;

class QuebraDeLinhasTest extends TestCase
{
    private const LARGURA_MM = 31.5;

    private function larguraEmMm(string $texto, float $tamanhoPt, bool $negrito = false): float
    {
        $opcoes = new Options;
        $opcoes->set('defaultFont', 'DejaVu Sans');
        $metricas = (new Dompdf($opcoes))->getFontMetrics();
        $fonte = $metricas->getFont('DejaVu Sans', $negrito ? 'bold' : 'normal');

        return $metricas->getTextWidth($texto, $fonte, $tamanhoPt) * 25.4 / 72;
    }

    public function test_texto_curto_fica_numa_linha(): void
    {
        $this->assertSame(['Ácido cítrico'], (new QuebraDeLinhas)->quebrar('  Ácido   cítrico ', 7, self::LARGURA_MM, 2));
    }

    public function test_quebra_entre_palavras_e_cada_linha_cabe_na_largura(): void
    {
        $linhas = (new QuebraDeLinhas)->quebrar('Manga Tommy Atkins', 8, self::LARGURA_MM, 2, negrito: true);

        $this->assertSame(['Manga Tommy', 'Atkins'], $linhas);
    }

    public function test_corta_com_reticencias_quando_passa_do_limite_de_linhas(): void
    {
        $nome = 'COOPERATIVA AGROPECUÁRIA DO VALE DO SÃO FRANCISCO LTDA';
        $linhas = (new QuebraDeLinhas)->quebrar($nome, 7, self::LARGURA_MM, 2);

        $this->assertCount(2, $linhas);
        $this->assertStringEndsWith('…', $linhas[1]);
        $this->assertStringStartsWith(rtrim(mb_substr($linhas[1], 0, -1)), mb_substr($nome, mb_strlen($linhas[0]) + 1));

        foreach ($linhas as $linha) {
            $this->assertLessThanOrEqual(self::LARGURA_MM, $this->larguraEmMm($linha, 7), $linha);
        }
    }

    public function test_maiusculas_ocupam_mais_espaco_que_minusculas(): void
    {
        $quebra = new QuebraDeLinhas;
        $minusculas = $quebra->quebrar('polpa de acerola congelada para industria', 8, self::LARGURA_MM, 1, negrito: true);
        $maiusculas = $quebra->quebrar('POLPA DE ACEROLA CONGELADA PARA INDUSTRIA', 8, self::LARGURA_MM, 1, negrito: true);

        $this->assertGreaterThan(mb_strlen($maiusculas[0]), mb_strlen($minusculas[0]));
        $this->assertLessThanOrEqual(self::LARGURA_MM, $this->larguraEmMm($maiusculas[0], 8, true));
    }

    public function test_palavra_maior_que_a_linha_e_quebrada_por_letras(): void
    {
        $linhas = (new QuebraDeLinhas)->quebrar('LOTE-2026-09-ACEROLA-000123-XYZ-0001', 7, self::LARGURA_MM, 1);

        $this->assertCount(1, $linhas);
        $this->assertStringStartsWith('LOTE-2026-09-', $linhas[0]);
        $this->assertStringEndsWith('…', $linhas[0]);
        $this->assertLessThanOrEqual(self::LARGURA_MM, $this->larguraEmMm($linhas[0], 7));

        $duasLinhas = (new QuebraDeLinhas)->quebrar('LOTE20260900012300000000001', 7, 25, 2);

        $this->assertCount(2, $duasLinhas);
        $this->assertSame('LOTE20260900012300000000001', implode('', $duasLinhas));
    }
}
