<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;

final class GeradorDePdf
{
    public static function gerar(string $html, string $titulo, string $autor = '', bool $numerarPaginas = true): string
    {
        $opcoes = new Options;
        $opcoes->set('defaultFont', 'DejaVu Sans');
        $opcoes->set('isRemoteEnabled', false);
        $opcoes->set('isPhpEnabled', false);

        $dompdf = new Dompdf($opcoes);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->addInfo('Title', $titulo);
        $dompdf->addInfo('Author', $autor);
        $dompdf->render();

        if ($numerarPaginas) {
            $fonte = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
            $dompdf->getCanvas()->page_text(505, 810, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fonte, 7.5, [0.36, 0.42, 0.38]);
        }

        return $dompdf->output();
    }
}
