<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Options;

final class QuebraDeLinhas
{
    private const FONTE = 'DejaVu Sans';

    private const RETICENCIAS = '…';

    private ?FontMetrics $metricas = null;

    /** @return list<string> */
    public function quebrar(string $texto, float $tamanhoPt, float $larguraMm, int $maximoDeLinhas, bool $negrito = false): array
    {
        $fonte = $this->metricas()->getFont(self::FONTE, $negrito ? 'bold' : 'normal');
        $largura = $larguraMm * 72 / 25.4;
        $cabe = fn (string $trecho) => $this->metricas()->getTextWidth($trecho, $fonte, $tamanhoPt) <= $largura;

        $resto = trim((string) preg_replace('/\s+/u', ' ', $texto));
        $linhas = [];

        while ($resto !== '' && count($linhas) < $maximoDeLinhas - 1 && ! $cabe($resto)) {
            $linha = $this->porPalavras($resto, $cabe);

            if ($linha === '') {
                $linha = $this->porLetras($resto, $cabe);
            }

            $linhas[] = $linha;
            $resto = ltrim(mb_substr($resto, mb_strlen($linha)));
        }

        if ($resto !== '') {
            $linhas[] = $cabe($resto) ? $resto : rtrim($this->porLetras($resto, fn (string $trecho) => $cabe(rtrim($trecho).self::RETICENCIAS))).self::RETICENCIAS;
        }

        return $linhas;
    }

    private function porPalavras(string $texto, callable $cabe): string
    {
        $linha = '';

        foreach (explode(' ', $texto) as $palavra) {
            $junto = $linha === '' ? $palavra : $linha.' '.$palavra;

            if (! $cabe($junto)) {
                break;
            }

            $linha = $junto;
        }

        return $linha;
    }

    private function porLetras(string $texto, callable $cabe): string
    {
        $tamanho = mb_strlen($texto);

        while ($tamanho > 1 && ! $cabe(mb_substr($texto, 0, $tamanho))) {
            $tamanho--;
        }

        return mb_substr($texto, 0, $tamanho);
    }

    private function metricas(): FontMetrics
    {
        if ($this->metricas === null) {
            $opcoes = new Options;
            $opcoes->set('defaultFont', self::FONTE);
            $this->metricas = (new Dompdf($opcoes))->getFontMetrics();
        }

        return $this->metricas;
    }
}
