<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Exportacao em CSV pensada para abrir direto no Excel em portugues do Brasil.
 *
 * Tres detalhes que decidem se o arquivo abre certo ou vira uma coluna so:
 *   - separador ponto e virgula, e nao virgula, porque no locale pt-BR a
 *     virgula ja e o separador decimal;
 *   - numeros com virgula decimal, pelo mesmo motivo;
 *   - BOM UTF-8 no inicio, sem o qual o Excel le os acentos como simbolos.
 */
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

    /** Numeros saem com virgula decimal; nulo vira celula vazia. */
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

        // Decimais que ja vem como string do banco ("1710.00")
        if (is_string($valor) && preg_match('/^-?\d+\.\d+$/', $valor) === 1) {
            return str_replace('.', ',', $valor);
        }

        return self::neutralizarFormula((string) $valor);
    }

    /**
     * Impede injecao de formula (CSV injection).
     *
     * Excel e LibreOffice interpretam como FORMULA qualquer celula que comece
     * com = + - @ ou com tab/CR. Um produto cadastrado como
     * =HYPERLINK("http://site-malicioso","clique") viraria um link ativo na
     * planilha de quem abrisse o relatorio — e o cadastro passa por todas as
     * validacoes, porque e so um texto.
     *
     * O apostrofo inicial e a convencao das planilhas para "trate como texto":
     * ele nao aparece na celula, mas desarma a interpretacao.
     *
     * Chega aqui apenas texto: os ramos numericos acima ja retornaram, entao
     * um "-5,00" legitimo nunca e prefixado.
     */
    private static function neutralizarFormula(string $texto): string
    {
        return preg_match('/^[=+\-@\t\r]/', $texto) === 1 ? "'".$texto : $texto;
    }
}
