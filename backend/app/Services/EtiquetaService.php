<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Recebimento;
use App\Support\ConteudoDaEtiqueta;
use App\Support\Formato;
use App\Support\GeradorDePdf;
use App\Support\QuebraDeLinhas;
use Carbon\CarbonInterface;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class EtiquetaService
{
    public const TEXTO_LARGURA_MM = 31.5;

    public const NOME_PT = 8.0;

    public const TEXTO_PT = 7.0;

    private const MEMORIA_DO_PDF = 256 * 1024 * 1024;

    private const SEGUNDOS_DO_PDF = 120;

    public function __construct(private readonly QuebraDeLinhas $quebra) {}

    public function etiquetasPorFolha(): int
    {
        return (int) config('etiquetas.folha.colunas') * (int) config('etiquetas.folha.linhas');
    }

    /** @return list<array{posicao: int, linha: int, coluna: int, x_mm: float, y_mm: float}> */
    public function grade(): array
    {
        $folha = config('etiquetas.folha');

        return array_map(function (int $indice) use ($folha) {
            $linha = intdiv($indice, $folha['colunas']);
            $coluna = $indice % $folha['colunas'];

            return [
                'posicao' => $indice + 1,
                'linha' => $linha + 1,
                'coluna' => $coluna + 1,
                'x_mm' => round($folha['margem_esquerda_mm'] + (float) config('etiquetas.ajuste_x_mm')
                    + $coluna * ($folha['etiqueta_largura_mm'] + $folha['espaco_entre_colunas_mm']), 2),
                'y_mm' => round($folha['margem_superior_mm'] + (float) config('etiquetas.ajuste_y_mm')
                    + $linha * ($folha['etiqueta_altura_mm'] + $folha['espaco_entre_linhas_mm']), 2),
            ];
        }, range(0, $this->etiquetasPorFolha() - 1));
    }

    /**
     * @template T
     *
     * @param  list<array{etiqueta: T, copias: int}>  $itens
     * @return list<list<array{posicao: int, linha: int, coluna: int, x_mm: float, y_mm: float, etiqueta: T}>>
     */
    public function distribuir(array $itens, int $inicio = 1): array
    {
        $grade = $this->grade();
        $porFolha = count($grade);
        $folhas = [];
        $usadas = $inicio - 1;

        foreach ($itens as $item) {
            for ($copia = 0; $copia < $item['copias']; $copia++) {
                $folhas[intdiv($usadas, $porFolha)][] = [...$grade[$usadas % $porFolha], 'etiqueta' => $item['etiqueta']];
                $usadas++;
            }
        }

        return array_values($folhas);
    }

    /** @return array{codigo: string, qr: string, tipo: string, nome: list<string>, campos: list<array{rotulo?: string, linhas: list<string>}>} */
    public function doRecebimento(Recebimento $recebimento): array
    {
        return [
            'codigo' => $recebimento->codigo,
            'qr' => $this->qrCode(ConteudoDaEtiqueta::montar($recebimento->empresa_id, $recebimento->codigo)),
            'tipo' => 'Recebimento',
            'nome' => $this->nome($recebimento->materiaPrima->nome),
            'campos' => [
                $recebimento->fornecedor
                    ? ['rotulo' => 'Fornecedor', 'linhas' => $this->texto($recebimento->fornecedor->nome, 2)]
                    : ['linhas' => $this->texto('Fornecedor não informado', 2)],
                ['rotulo' => 'Lote do fornecedor', 'linhas' => $this->texto($recebimento->numero_lote, 1)],
                ['linhas' => $this->texto('Recebido: '.($recebimento->data_recebimento
                    ? Formato::data($recebimento->data_recebimento)
                    : 'data não informada'), 2)],
                $this->validade($recebimento->data_validade),
            ],
        ];
    }

    /** @return array{codigo: string, qr: string, tipo: string, nome: list<string>, campos: list<array{rotulo?: string, linhas: list<string>}>} */
    public function doLote(Lote $lote): array
    {
        return [
            'codigo' => $lote->codigo_lote,
            'qr' => $this->qrCode(ConteudoDaEtiqueta::montar($lote->empresa_id, $lote->codigo_lote)),
            'tipo' => 'Lote de produção',
            'nome' => $this->nome($lote->produto->nome),
            'campos' => [
                ['linhas' => $this->texto('Fabricação: '.Formato::data($lote->data_fabricacao), 1)],
                $this->validade($lote->data_validade),
            ],
        ];
    }

    public function qrCode(string $conteudo): string
    {
        $opcoes = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'eccLevel' => EccLevel::Q,
            'scale' => 6,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'imageTransparent' => false,
        ]);

        return (new QRCode($opcoes))->render($conteudo);
    }

    /** @param  list<list<array<string, mixed>>>  $folhas */
    public function html(array $folhas): string
    {
        return view('pdf.etiquetas', [
            'folhas' => $folhas,
            'grade' => $this->grade(),
            'modelo' => config('etiquetas.folha'),
            'contorno' => (bool) config('etiquetas.contorno'),
            'texto' => ['largura_mm' => self::TEXTO_LARGURA_MM + 0.5, 'nome_pt' => self::NOME_PT, 'texto_pt' => self::TEXTO_PT],
        ])->render();
    }

    /** @param  list<list<array<string, mixed>>>  $folhas */
    public function pdf(array $folhas, string $titulo, string $autor = ''): string
    {
        $this->garantirMemoria();
        $this->garantirTempo();

        return GeradorDePdf::gerar($this->html($folhas), $titulo, $autor, numerarPaginas: false);
    }

    private function garantirMemoria(): void
    {
        $limite = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($limite !== -1 && $limite < self::MEMORIA_DO_PDF) {
            ini_set('memory_limit', (string) self::MEMORIA_DO_PDF);
        }
    }

    private function garantirTempo(): void
    {
        $limite = (int) ini_get('max_execution_time');

        if ($limite !== 0 && $limite < self::SEGUNDOS_DO_PDF) {
            set_time_limit(self::SEGUNDOS_DO_PDF);
        }
    }

    /** @return list<string> */
    private function nome(string $nome): array
    {
        return $this->quebra->quebrar($nome, self::NOME_PT, self::TEXTO_LARGURA_MM, 2, negrito: true);
    }

    /** @return list<string> */
    private function texto(string $texto, int $linhas): array
    {
        return $this->quebra->quebrar($texto, self::TEXTO_PT, self::TEXTO_LARGURA_MM, $linhas);
    }

    /** @return array{linhas: list<string>} */
    private function validade(?CarbonInterface $data): array
    {
        return ['linhas' => $this->texto($data ? 'Validade: '.Formato::data($data) : 'Sem validade', 1)];
    }
}
