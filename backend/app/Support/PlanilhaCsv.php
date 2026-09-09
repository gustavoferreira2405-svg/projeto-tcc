<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class PlanilhaCsv
{
    private const BOM = "\xEF\xBB\xBF";

    private const SEPARADOR = ';';

    /**
     * @param  array<int, string>  $cabecalho
     * @param  iterable<int, array<int, mixed>>  $linhas
     */
    public static function baixar(string $nomeArquivo, array $cabecalho, iterable $linhas): StreamedResponse
    {
        return response()->streamDownload(
            function () use ($cabecalho, $linhas) {
                $saida = fopen('php://output', 'w');
                fwrite($saida, self::BOM);

                fputcsv($saida, $cabecalho, self::SEPARADOR);

                foreach ($linhas as $linha) {
                    fputcsv($saida, array_map(self::formatarCelula(...), $linha), self::SEPARADOR);
                }

                fclose($saida);
            },
            $nomeArquivo,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Cache-Control' => 'no-store',
            ],
        );
    }

    private static function formatarCelula(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }

        if (is_bool($valor)) {
            return $valor ? 'Sim' : 'Nao';
        }

        if (is_numeric($valor) && ! is_string($valor)) {
            return str_replace('.', ',', (string) $valor);
        }

        if (is_string($valor) && preg_match('/^-?\d+\.\d+$/', $valor) === 1) {
            return str_replace('.', ',', $valor);
        }

        return self::neutralizarFormula((string) $valor);
    }

    private static function neutralizarFormula(string $texto): string
    {
        return preg_match('/^[=+\-@\t\r]/', $texto) === 1 ? "'".$texto : $texto;
    }
}
