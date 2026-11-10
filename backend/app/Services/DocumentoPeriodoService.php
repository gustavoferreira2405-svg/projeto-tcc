<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Produto;
use App\Models\User;
use App\Support\FiltroDeLotes;
use App\Support\Formato;
use App\Support\GeradorDePdf;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class DocumentoPeriodoService
{
    public const LOTES_MAXIMOS_NO_PDF = 300;

    public function __construct(private readonly IndicadorService $indicadores) {}

    public function conferirTamanho(FiltroDeLotes $filtro): void
    {
        $total = $filtro->consulta()->count();

        if ($total <= self::LOTES_MAXIMOS_NO_PDF) {
            return;
        }

        $filtros = $filtro->comoArray();
        $comPeriodo = isset($filtros['data_inicio']) || isset($filtros['data_fim']);
        $limite = Formato::numero(self::LOTES_MAXIMOS_NO_PDF);
        $lotes = Formato::numero($total);

        throw ValidationException::withMessages([
            'periodo' => $comPeriodo
                ? "O resumo em PDF sai com até {$limite} lotes, e o período escolhido tem {$lotes}. Escolha um período menor em Produzidos de e Até e exporte de novo."
                : "O resumo em PDF sai com até {$limite} lotes, e todo o histórico tem {$lotes}. Escolha um período em Produzidos de e Até e exporte de novo.",
        ]);
    }

    /** @return array<string, mixed> */
    public function dados(FiltroDeLotes $filtro, User $emissor): array
    {
        $filtros = $filtro->comoArray();
        $lotes = $this->lotes($filtro);
        $unidadePorProduto = collect($lotes)->pluck('unidade_medida', 'produto_id');

        return [
            'empresa' => $emissor->empresa,
            'periodo' => $this->descreverPeriodo($filtros),
            'fabricacoes' => $this->primeiraEUltimaFabricacao($filtro),
            'produto' => isset($filtros['produto_id']) ? Produto::find($filtros['produto_id'])?->nome : null,
            'resumo' => $this->indicadores->resumo($filtro),
            'por_produto' => array_map(
                fn (array $linha) => $linha + ['unidade_medida' => $unidadePorProduto[$linha['id']] ?? null],
                $this->indicadores->comparativo($filtro, 'produto'),
            ),
            'lotes' => $lotes,
            'emissor' => $emissor->name,
            'emitido_em' => Carbon::now()->setTimezone(config('app.fuso_de_exibicao')),
        ];
    }

    public function html(FiltroDeLotes $filtro, User $emissor): string
    {
        return view('pdf.resumo-do-periodo', $this->dados($filtro, $emissor))->render();
    }

    public function pdf(FiltroDeLotes $filtro, User $emissor): string
    {
        $this->conferirTamanho($filtro);

        return GeradorDePdf::gerar(
            $this->html($filtro, $emissor),
            'Resumo da produção',
            $emissor->empresa?->nomeDeExibicao() ?? '',
        );
    }

    /** @param  array<string, mixed>  $filtros */
    private function descreverPeriodo(array $filtros): string
    {
        $inicio = Formato::data($filtros['data_inicio'] ?? null);
        $fim = Formato::data($filtros['data_fim'] ?? null);

        return match (true) {
            $inicio !== '' && $fim !== '' => "De {$inicio} a {$fim}",
            $inicio !== '' => "A partir de {$inicio}",
            $fim !== '' => "Até {$fim}",
            default => 'Todo o histórico',
        };
    }

    /** @return array{primeira: string, ultima: string}|null */
    private function primeiraEUltimaFabricacao(FiltroDeLotes $filtro): ?array
    {
        $datas = $filtro->consulta()
            ->selectRaw('min(data_fabricacao) as primeira, max(data_fabricacao) as ultima')
            ->toBase()
            ->first();

        if (! $datas?->primeira) {
            return null;
        }

        return [
            'primeira' => Formato::data($datas->primeira),
            'ultima' => Formato::data($datas->ultima),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function lotes(FiltroDeLotes $filtro): array
    {
        return $filtro->consulta()
            ->with('produto')
            ->withSum('materiasPrimasPrincipais as mp_principal', 'quantidade_utilizada')
            ->withSum('materiasPrimas as custo_mp', 'custo_total')
            ->orderBy('data_fabricacao')
            ->orderBy('id')
            ->get()
            ->map(function (Lote $lote) {
                $produzido = (float) $lote->quantidade_produzida;
                $custo = round((float) ($lote->custo_mp ?? 0), 2);

                return [
                    'codigo_lote' => $lote->codigo_lote,
                    'produto_id' => $lote->produto_id,
                    'produto' => $lote->produto->nome,
                    'data_fabricacao' => $lote->data_fabricacao,
                    'quantidade_produzida' => $produzido,
                    'unidade_medida' => $lote->unidade_medida,
                    'custo_materia_prima' => $custo,
                    'custo_unitario' => $produzido > 0 ? $custo / $produzido : null,
                    ...$this->indicadores->rendimentoEDesperdicio($produzido, (float) ($lote->mp_principal ?? 0)),
                ];
            })
            ->all();
    }
}
