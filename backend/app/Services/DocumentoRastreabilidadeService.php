<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\User;
use App\Support\GeradorDePdf;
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
        return GeradorDePdf::gerar(
            $this->htmlDoLote($lote, $emissor),
            'Rastreabilidade do lote '.$lote->codigo_lote,
            $emissor->empresa?->nomeDeExibicao() ?? '',
        );
    }

    public function nomeDoArquivo(Lote $lote): string
    {
        return 'rastreabilidade-'.preg_replace('/[^A-Za-z0-9-]/', '', $lote->codigo_lote).'.pdf';
    }
}
