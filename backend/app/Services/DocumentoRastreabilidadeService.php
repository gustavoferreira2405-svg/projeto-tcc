<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Carbon;

class DocumentoRastreabilidadeService
{
    public function __construct(private readonly RastreabilidadeService $rastreabilidade) {}

    /** @return array<string, mixed> */
    public function dadosDoLote(Lote $lote, User $emissor): array
    {
        $percurso = $this->rastreabilidade->montante($lote);
        $empresa = $emissor->empresa;

        return [
            'empresa' => $empresa,
            'lote' => $percurso['lote'],
            'origens' => $percurso['origens'],
            'destinos' => $percurso['destinos'],
            'resumo' => $percurso['resumo'],
            'emissor' => $emissor->name,
            'emitido_em' => Carbon::now()->setTimezone(config('app.fuso_de_exibicao')),
        ];
    }

    public function htmlDoLote(Lote $lote, User $emissor): string
    {
        return view('pdf.rastreabilidade-lote', $this->dadosDoLote($lote, $emissor))->render();
    }

    public function pdfDoLote(Lote $lote, User $emissor): string
    {
        $opcoes = new Options;
        $opcoes->set('defaultFont', 'DejaVu Sans');
        $opcoes->set('isRemoteEnabled', false);
        $opcoes->set('isPhpEnabled', false);

        $dompdf = new Dompdf($opcoes);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($this->htmlDoLote($lote, $emissor), 'UTF-8');
        $dompdf->addInfo('Title', 'Rastreabilidade do lote '.$lote->codigo_lote);
        $dompdf->addInfo('Author', $emissor->empresa?->nomeDeExibicao() ?? '');
        $dompdf->render();

        $fonte = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $dompdf->getCanvas()->page_text(505, 810, 'Página {PAGE_NUM} de {PAGE_COUNT}', $fonte, 7.5, [0.36, 0.42, 0.38]);

        return $dompdf->output();
    }

    public function nomeDoArquivo(Lote $lote): string
    {
        return 'rastreabilidade-'.preg_replace('/[^A-Za-z0-9-]/', '', $lote->codigo_lote).'.pdf';
    }
}
