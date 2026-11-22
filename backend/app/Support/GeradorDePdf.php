<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;

final class GeradorDePdf
{
    public const RETRATO = 'portrait';

    public const PAISAGEM = 'landscape';

    /** Posição do "Página X de Y", em pontos, no canto de baixo à direita de cada orientação do A4. */
    private const NUMERO_DA_PAGINA = [self::RETRATO => [505, 810], self::PAISAGEM => [752, 567]];

    public static function gerar(string $html, string $titulo, string $autor = '', bool $numerarPaginas = true, string $orientacao = self::RETRATO): string
    {
        $opcoes = new Options;
        $opcoes->set('defaultFont', 'DejaVu Sans');
        $opcoes->set('isRemoteEnabled', false);
        $opcoes->set('isPhpEnabled', false);

        $dompdf = new Dompdf($opcoes);
        $dompdf->setPaper('A4', $orientacao);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->addInfo('Title', $titulo);
        $dompdf->addInfo('Author', $autor);
        $dompdf->render();

        if ($numerarPaginas) {
            $fonte = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            [$x, $y] = self::NUMERO_DA_PAGINA[$orientacao] ?? self::NUMERO_DA_PAGINA[self::RETRATO];
            $dompdf->getCanvas()->page_text($x, $y, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fonte, 7.5, [0.36, 0.42, 0.38]);
        }

        return $dompdf->output();
    }
}
