<?php

namespace App\Services;

use App\Models\Expedicao;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Formato;
use App\Support\GeradorDePdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Relatório de rastreabilidade do período, em tabelas: a entrada de matéria-prima,
 * a produção e a expedição por produto e a origem e o destino de cada lote.
 *
 * Só leitura, sem dinheiro, com as consultas agregadas no banco: o número de
 * consultas não cresce com o número de lotes. Os modelos trazem o escopo da
 * empresa da conta e deixam de fora o lote e a expedição excluídos.
 */
class RelatorioRastreabilidadePeriodoService
{
    public const LOTES_MAXIMOS = DocumentoPeriodoService::LOTES_MAXIMOS_NO_PDF;

    public const AVISO_DO_RODAPE = 'Este relatório não inclui recolhimento nem descarte, que não são registrados no sistema.';

    public function pdf(string $inicio, string $fim, ?int $produtoId, User $emissor): string
    {
        $this->conferirTamanho($inicio, $fim, $produtoId);

        return GeradorDePdf::gerar(
            $this->html($inicio, $fim, $produtoId, $emissor),
            'Relatório de rastreabilidade do período',
            $emissor->empresa?->nomeDeExibicao() ?? '',
            orientacao: GeradorDePdf::PAISAGEM,
        );
    }

    public function html(string $inicio, string $fim, ?int $produtoId, User $emissor): string
    {
        return view('pdf.rastreabilidade-periodo', $this->dados($inicio, $fim, $produtoId, $emissor))->render();
    }

    public function nomeDoArquivo(string $inicio, string $fim): string
    {
        return "rastreabilidade-{$inicio}-a-{$fim}.pdf";
    }

    public function conferirTamanho(string $inicio, string $fim, ?int $produtoId): void
    {
        $total = $this->consultaDeLotes($inicio, $fim, $produtoId)->count();

        if ($total <= self::LOTES_MAXIMOS) {
            return;
        }

        throw ValidationException::withMessages([
            'periodo' => 'O relatório sai com até '.Formato::numero(self::LOTES_MAXIMOS).' lotes, e o período escolhido tem '
                .Formato::numero($total).'. Escolha um período menor.',
        ]);
    }

    /** @return array<string, mixed> */
    public function dados(string $inicio, string $fim, ?int $produtoId, User $emissor): array
    {
        $entradas = $this->entradas($inicio, $fim);
        $produtos = $this->produtos($inicio, $fim, $produtoId);

        return [
            'empresa' => $emissor->empresa,
            'periodo' => $inicio === $fim ? Formato::data($inicio) : Formato::data($inicio).' a '.Formato::data($fim),
            'fim' => Formato::data($fim),
            'produto' => $produtoId ? Produto::query()->whereKey($produtoId)->value('nome') : null,
            'entradas' => $entradas,
            'totais_de_entrada' => $this->somarPorUnidade($entradas, 'quantidade'),
            'produtos' => $produtos,
            'totais_por_unidade' => $this->totaisDosProdutos($produtos),
            'lotes' => $this->lotes($inicio, $fim, $produtoId),
            'aviso' => self::AVISO_DO_RODAPE,
            'emissor' => $emissor->name,
            'emitido_em' => Carbon::now()->setTimezone(config('app.fuso_de_exibicao')),
        ];
    }

    /**
     * Recebimentos com data no período, por matéria-prima. O recebimento sem data
     * conta pelo dia do cadastro, como no código do recebimento.
     *
     * @return list<array<string, mixed>>
     */
    private function entradas(string $inicio, string $fim): array
    {
        $fuso = config('app.fuso_de_exibicao');

        return Recebimento::query()
            ->join('materias_primas as mp', 'mp.id', '=', 'recebimentos.materia_prima_id')
            ->leftJoin('fornecedores as f', 'f.id', '=', 'recebimentos.fornecedor_id')
            ->whereRaw(
                "coalesce(recebimentos.data_recebimento, (recebimentos.created_at at time zone 'UTC' at time zone ?)::date) between ? and ?",
                [$fuso, $inicio, $fim],
            )
            ->groupBy('mp.id', 'mp.nome', 'mp.unidade_medida')
            ->orderBy('mp.nome')
            ->selectRaw(
                "mp.nome as materia_prima, mp.unidade_medida as unidade,
                 coalesce(sum(recebimentos.quantidade_recebida), 0) as quantidade,
                 count(*) as recebimentos,
                 count(*) - count(recebimentos.quantidade_recebida) as sem_quantidade,
                 string_agg(distinct f.nome, ', ' order by f.nome) as fornecedores"
            )
            ->toBase()
            ->get()
            ->map(fn ($linha) => [
                'materia_prima' => $linha->materia_prima,
                'unidade' => $linha->unidade,
                'quantidade' => round((float) $linha->quantidade, 4),
                'recebimentos' => (int) $linha->recebimentos,
                'sem_quantidade' => (int) $linha->sem_quantidade,
                'fornecedores' => (string) $linha->fornecedores,
            ])
            ->all();
    }

    /**
     * Por produto: o produzido nos lotes fabricados no período, o expedido nas
     * expedições do período (de qualquer lote), o saldo na data final e os destinos.
     *
     * @return list<array<string, mixed>>
     */
    private function produtos(string $inicio, string $fim, ?int $produtoId): array
    {
        $producao = Lote::query()
            ->when($produtoId, fn (Builder $q) => $q->where('lotes.produto_id', $produtoId))
            ->where('lotes.data_fabricacao', '<=', $fim)
            ->groupBy('lotes.produto_id')
            ->selectRaw(
                'lotes.produto_id,
                 sum(case when lotes.data_fabricacao >= ? then lotes.quantidade_produzida else 0 end) as no_periodo,
                 sum(lotes.quantidade_produzida) as ate_o_fim',
                [$inicio],
            )
            ->toBase()
            ->get()
            ->keyBy('produto_id');

        $destino = "nullif(concat_ws('/', c.municipio, c.uf), '')";
        $noPeriodo = "case when expedicoes.data_expedicao >= ? then {$destino} end";

        $saidas = Expedicao::query()
            ->join('expedicao_itens as i', 'i.expedicao_id', '=', 'expedicoes.id')
            ->join('lotes as l', fn ($j) => $j->on('l.id', '=', 'i.lote_id')->whereNull('l.deleted_at'))
            ->join('clientes as c', 'c.id', '=', 'expedicoes.cliente_id')
            ->when($produtoId, fn (Builder $q) => $q->where('l.produto_id', $produtoId))
            ->where('expedicoes.data_expedicao', '<=', $fim)
            ->groupBy('l.produto_id')
            ->selectRaw(
                "l.produto_id,
                 sum(case when expedicoes.data_expedicao >= ? then i.quantidade else 0 end) as no_periodo,
                 sum(i.quantidade) as ate_o_fim,
                 string_agg(distinct {$noPeriodo}, '|') as destinos",
                [$inicio, $inicio],
            )
            ->toBase()
            ->get()
            ->keyBy('produto_id');

        return Produto::query()
            ->when($produtoId, fn (Builder $q) => $q->whereKey($produtoId))
            ->orderBy('nome')
            ->get(['id', 'nome', 'unidade_medida'])
            ->map(function (Produto $produto) use ($producao, $saidas) {
                $feito = $producao->get($produto->id);
                $saiu = $saidas->get($produto->id);

                return [
                    'produto' => $produto->nome,
                    'unidade' => $produto->unidade_medida,
                    'produzido' => round((float) ($feito->no_periodo ?? 0), 4),
                    'expedido' => round((float) ($saiu->no_periodo ?? 0), 4),
                    'saldo' => round((float) ($feito->ate_o_fim ?? 0) - (float) ($saiu->ate_o_fim ?? 0), 4),
                    'destinos' => $this->emOrdem($saiu->destinos ?? null),
                ];
            })
            ->filter(fn (array $linha) => $linha['produzido'] > 0 || $linha['expedido'] > 0 || $linha['saldo'] > 0)
            ->values()
            ->all();
    }

    private function emOrdem(?string $destinos): string
    {
        $lista = array_filter(explode('|', (string) $destinos));
        usort($lista, fn (string $a, string $b) => strcmp(Str::ascii($a), Str::ascii($b)));

        return implode(', ', $lista);
    }

    /**
     * @param  list<array<string, mixed>>  $produtos
     * @return array<string, array{produzido: float, expedido: float, saldo: float}>
     */
    private function totaisDosProdutos(array $produtos): array
    {
        $totais = [];

        foreach ($produtos as $linha) {
            $total = $totais[$linha['unidade']] ?? ['produzido' => 0.0, 'expedido' => 0.0, 'saldo' => 0.0];

            foreach (['produzido', 'expedido', 'saldo'] as $campo) {
                $total[$campo] = round($total[$campo] + $linha[$campo], 4);
            }

            $totais[$linha['unidade']] = $total;
        }

        return $totais;
    }

    /**
     * @param  list<array<string, mixed>>  $linhas
     * @return array<string, float>
     */
    private function somarPorUnidade(array $linhas, string $campo): array
    {
        $totais = [];

        foreach ($linhas as $linha) {
            $totais[$linha['unidade']] = round(($totais[$linha['unidade']] ?? 0.0) + $linha[$campo], 4);
        }

        return $totais;
    }

    /** @return Builder<Lote> */
    private function consultaDeLotes(string $inicio, string $fim, ?int $produtoId): Builder
    {
        return Lote::query()
            ->when($produtoId, fn (Builder $q) => $q->where('lotes.produto_id', $produtoId))
            ->where(fn (Builder $q) => $q
                ->whereBetween('lotes.data_fabricacao', [$inicio, $fim])
                ->orWhereExists(fn ($existe) => $existe->selectRaw('1')
                    ->from('expedicao_itens as i')
                    ->join('expedicoes as e', 'e.id', '=', 'i.expedicao_id')
                    ->whereColumn('i.lote_id', 'lotes.id')
                    ->whereNull('e.deleted_at')
                    ->whereBetween('e.data_expedicao', [$inicio, $fim])));
    }

    /**
     * Lotes fabricados no período e lotes com expedição no período, com a origem,
     * o destino no período e quantas expedições do lote ficaram fora dele.
     *
     * @return list<array<string, mixed>>
     */
    private function lotes(string $inicio, string $fim, ?int $produtoId): array
    {
        $lotes = $this->consultaDeLotes($inicio, $fim, $produtoId)
            ->join('produtos as p', 'p.id', '=', 'lotes.produto_id')
            ->orderBy('lotes.data_fabricacao')
            ->orderBy('lotes.codigo_lote')
            ->toBase()
            ->get([
                'lotes.id', 'lotes.codigo_lote', 'p.nome as produto', 'lotes.unidade_medida',
                'lotes.data_fabricacao', 'lotes.data_validade', 'lotes.quantidade_produzida',
            ]);

        if ($lotes->isEmpty()) {
            return [];
        }

        $ids = $lotes->pluck('id')->all();
        $origens = $this->origens($ids);
        $destinos = $this->destinos($ids, $inicio, $fim);
        $fora = $this->expedicoesForaDoPeriodo($ids, $inicio, $fim);

        return $lotes->map(fn ($lote) => [
            'codigo_lote' => $lote->codigo_lote,
            'produto' => $lote->produto,
            'unidade' => $lote->unidade_medida,
            'data_fabricacao' => $lote->data_fabricacao,
            'data_validade' => $lote->data_validade,
            'quantidade_produzida' => round((float) $lote->quantidade_produzida, 4),
            'origens' => $origens->get($lote->id, collect())->values()->all(),
            'destinos' => $destinos->get($lote->id, collect())->values()->all(),
            'fora_do_periodo' => (int) ($fora[$lote->id] ?? 0),
        ])->all();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Collection<int, array<string, mixed>>>
     */
    private function origens(array $ids): Collection
    {
        return LoteMateriaPrima::query()
            ->whereIn('lote_materias_primas.lote_id', $ids)
            ->join('recebimentos as r', 'r.id', '=', 'lote_materias_primas.recebimento_id')
            ->join('materias_primas as m', 'm.id', '=', 'lote_materias_primas.materia_prima_id')
            ->leftJoin('fornecedores as f', 'f.id', '=', 'r.fornecedor_id')
            ->orderByDesc('lote_materias_primas.principal')
            ->orderBy('lote_materias_primas.id')
            ->toBase()
            ->get([
                'lote_materias_primas.lote_id', 'r.codigo', 'm.nome as materia_prima', 'r.numero_lote',
                'f.nome as fornecedor', 'r.documento_fiscal',
            ])
            ->groupBy('lote_id')
            ->map(fn (Collection $linhas) => $linhas->map(fn ($linha) => [
                'recebimento' => $linha->codigo,
                'materia_prima' => $linha->materia_prima,
                'lote_do_fornecedor' => $linha->numero_lote,
                'fornecedor' => $linha->fornecedor,
                'nota_fiscal' => $linha->documento_fiscal,
            ]));
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Collection<int, array<string, mixed>>>
     */
    private function destinos(array $ids, string $inicio, string $fim): Collection
    {
        return Expedicao::query()
            ->join('expedicao_itens as i', 'i.expedicao_id', '=', 'expedicoes.id')
            ->join('clientes as c', 'c.id', '=', 'expedicoes.cliente_id')
            ->whereIn('i.lote_id', $ids)
            ->whereBetween('expedicoes.data_expedicao', [$inicio, $fim])
            ->orderBy('expedicoes.data_expedicao')
            ->orderBy('expedicoes.id')
            ->toBase()
            ->get([
                'i.lote_id', 'expedicoes.data_expedicao', 'c.nome as cliente', 'c.municipio', 'c.uf',
                'i.quantidade', 'expedicoes.documento_fiscal',
            ])
            ->groupBy('lote_id')
            ->map(fn (Collection $linhas) => $linhas->map(fn ($linha) => [
                'data' => $linha->data_expedicao,
                'cliente' => $linha->cliente,
                'municipio' => collect([$linha->municipio, $linha->uf])->filter()->implode('/'),
                'quantidade' => round((float) $linha->quantidade, 4),
                'nota_fiscal' => $linha->documento_fiscal,
            ]));
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function expedicoesForaDoPeriodo(array $ids, string $inicio, string $fim): array
    {
        return Expedicao::query()
            ->join('expedicao_itens as i', 'i.expedicao_id', '=', 'expedicoes.id')
            ->whereIn('i.lote_id', $ids)
            ->where(fn (Builder $q) => $q->where('expedicoes.data_expedicao', '<', $inicio)->orWhere('expedicoes.data_expedicao', '>', $fim))
            ->groupBy('i.lote_id')
            ->selectRaw('i.lote_id, count(distinct expedicoes.id) as total')
            ->toBase()
            ->pluck('total', 'lote_id')
            ->map(fn ($total) => (int) $total)
            ->all();
    }
}
