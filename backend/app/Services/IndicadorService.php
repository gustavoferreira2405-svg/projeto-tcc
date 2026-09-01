<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Support\FiltroDeLotes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Deriva os indicadores de produtividade. Nenhum valor e armazenado.
 *
 * Rendimento e desperdicio usam a materia-prima marcada como PRINCIPAL, e nao
 * a soma de todas as matérias-primas do lote: somar 600 kg de manga com 2 kg de
 * acido citrico e 380 embalagens produziria um numero sem significado fisico.
 * Ver docs/indicadores.md, indicadores 3 e 4.
 */
class IndicadorService
{
    public function __construct(private readonly CustoService $custos) {}

    /**
     * @return array{
     *     quantidade_produzida: float,
     *     materia_prima_principal: float|null,
     *     consumo_materia_prima: float,
     *     rendimento_pct: float|null,
     *     desperdicio_pct: float|null
     * }
     */
    public function doLote(Lote $lote): array
    {
        $lote->loadMissing('materiasPrimas');

        $quantidadeProduzida = (float) $lote->quantidade_produzida;
        $principal = $lote->materiasPrimas->firstWhere('principal', true);
        $quantidadePrincipal = $principal ? (float) $principal->quantidade_utilizada : null;

        return [
            'quantidade_produzida' => $quantidadeProduzida,
            'materia_prima_principal' => $quantidadePrincipal,
            // Soma bruta de todas as MPs: o indicador 2 (consumo) e um
            // somatorio de consumo, nao uma razao — misturar unidades aqui
            // nao distorce nada, porque nada e dividido.
            'consumo_materia_prima' => round(
                $lote->materiasPrimas->sum(fn ($mp) => (float) $mp->quantidade_utilizada),
                4
            ),
            ...$this->rendimentoEDesperdicio($quantidadeProduzida, $quantidadePrincipal),
        ];
    }

    /**
     * Os SEIS indicadores para um recorte de lotes.
     *
     * Custo de materia-prima e custo unitario vem do CustoService, e nao sao
     * recalculados aqui: um segundo caminho de calculo para a mesma grandeza
     * acabaria divergindo do modulo de custos sobre o mesmo periodo.
     *
     * @return array<string, mixed>
     */
    public function resumo(FiltroDeLotes $filtro): array
    {
        $agregado = $this->agregar($filtro->consulta());
        $custos = $this->custos->resumoDoPeriodo($filtro);

        // Unidades presentes no recorte. Somar kg com litro nao produz um
        // "volume" com significado, entao a interface precisa saber disso.
        $unidades = $filtro->consulta()
            ->distinct()
            ->orderBy('unidade_medida')
            ->pluck('unidade_medida');

        return [
            'quantidade_lotes' => (int) $agregado->quantidade_lotes,
            // 1 e 2 — volume produzido e consumo de materia-prima
            'volume_produzido' => round((float) $agregado->volume_produzido, 4),
            'consumo_materia_prima' => round((float) $agregado->consumo_materia_prima, 4),
            'materia_prima_principal' => round((float) $agregado->materia_prima_principal, 4),
            // 3 e 4 — rendimento e desperdicio
            ...$this->rendimentoEDesperdicio(
                (float) $agregado->volume_produzido,
                (float) $agregado->materia_prima_principal,
            ),
            // 5 e 6 — custo de materia-prima do periodo e custo unitario medio
            'custo_materia_prima' => $custos['custo_materia_prima'],
            'custo_unitario_medio' => $custos['custo_unitario_medio'],
            'unidade_medida' => $unidades->count() === 1 ? $unidades->first() : null,
            'unidades_distintas' => $unidades->count(),
        ];
    }

    /**
     * Serie temporal para o grafico de linha.
     *
     * @param  'dia'|'semana'|'mes'  $agruparPor
     * @return array<int, array<string, mixed>>
     */
    public function series(FiltroDeLotes $filtro, string $agruparPor): array
    {
        $unidade = match ($agruparPor) {
            'dia' => 'day',
            'semana' => 'week',
            default => 'month',
        };

        $linhas = DB::query()
            ->fromSub($this->lotesComSomas($filtro), 'l')
            ->selectRaw("date_trunc('{$unidade}', l.data_fabricacao)::date as periodo")
            ->selectRaw($this->somasAgregadas())
            ->groupBy('periodo')
            ->orderBy('periodo')
            ->get();

        return $linhas->map(fn ($linha) => [
            'periodo' => $linha->periodo,
            ...$this->montarIndicadores($linha),
        ])->all();
    }

    /**
     * Comparativo para o grafico de barras.
     *
     * @param  'produto'|'lote'|'materia_prima'  $agruparPor
     * @return array<int, array<string, mixed>>
     */
    public function comparativo(FiltroDeLotes $filtro, string $agruparPor, int $limite = 30): array
    {
        if ($agruparPor === 'materia_prima') {
            return $this->comparativoPorMateriaPrima($filtro, $limite);
        }

        $agrupamento = $agruparPor === 'lote'
            ? ['coluna' => 'l.codigo_lote', 'id' => 'l.id']
            : ['coluna' => 'produtos.nome', 'id' => 'produtos.id'];

        $consulta = DB::query()
            ->fromSub($this->lotesComSomas($filtro), 'l')
            ->join('produtos', 'produtos.id', '=', 'l.produto_id')
            ->selectRaw("{$agrupamento['id']} as id, {$agrupamento['coluna']} as rotulo")
            ->selectRaw($this->somasAgregadas())
            ->groupBy(DB::raw("{$agrupamento['id']}, {$agrupamento['coluna']}"));

        // Por lote a lista pode ser enorme; mostra os de maior producao, que
        // e o recorte util num grafico de barras.
        $linhas = $agruparPor === 'lote'
            ? $consulta->orderByDesc('volume_produzido')->limit($limite)->get()
            : $consulta->orderBy('rotulo')->get();

        return $linhas->map(fn ($linha) => [
            'id' => (int) $linha->id,
            'rotulo' => $linha->rotulo,
            ...$this->montarIndicadores($linha),
        ])->all();
    }

    /**
     * Consumo e custo por materia-prima.
     *
     * Volume produzido e rendimento nao se aplicam a este agrupamento: uma
     * materia-prima atravessa varios lotes, e nao "produz" nada sozinha. Os
     * campos vem nulos em vez de zerados, para nao sugerir rendimento nulo.
     *
     * @return array<int, array<string, mixed>>
     */
    private function comparativoPorMateriaPrima(FiltroDeLotes $filtro, int $limite): array
    {
        $linhas = LoteMateriaPrima::query()
            ->whereHas('lote', $filtro->paraRelacaoLote())
            ->join('materias_primas', 'materias_primas.id', '=', 'lote_materias_primas.materia_prima_id')
            ->selectRaw('materias_primas.id, materias_primas.nome as rotulo, materias_primas.unidade_medida')
            ->selectRaw('count(distinct lote_materias_primas.lote_id) as quantidade_lotes')
            ->selectRaw('sum(lote_materias_primas.quantidade_utilizada) as consumo_materia_prima')
            ->selectRaw('sum(lote_materias_primas.custo_total) as custo_materia_prima')
            ->groupBy('materias_primas.id', 'materias_primas.nome', 'materias_primas.unidade_medida')
            ->orderByDesc('custo_materia_prima')
            ->limit($limite)
            ->get();

        return $linhas->map(fn ($linha) => [
            'id' => (int) $linha->id,
            'rotulo' => $linha->rotulo,
            'unidade_medida' => $linha->unidade_medida,
            'quantidade_lotes' => (int) $linha->quantidade_lotes,
            'volume_produzido' => null,
            'consumo_materia_prima' => round((float) $linha->consumo_materia_prima, 4),
            'materia_prima_principal' => null,
            'rendimento_pct' => null,
            'desperdicio_pct' => null,
            'custo_materia_prima' => round((float) $linha->custo_materia_prima, 2),
            'custo_unitario_medio' => null,
        ])->all();
    }

    /**
     * Subconsulta com as somas ja calculadas por lote, para que os
     * agrupamentos acima somem colunas em vez de carregar linhas.
     *
     * @return Builder<Lote>
     */
    private function lotesComSomas(FiltroDeLotes $filtro): Builder
    {
        return $filtro->consulta()
            ->select('lotes.id', 'lotes.codigo_lote', 'lotes.produto_id', 'lotes.data_fabricacao', 'lotes.quantidade_produzida')
            ->withSum('materiasPrimas as consumo_mp', 'quantidade_utilizada')
            ->withSum('materiasPrimasPrincipais as mp_principal', 'quantidade_utilizada')
            ->withSum('materiasPrimas as custo_mp', 'custo_total');
    }

    /** Expressoes de soma compartilhadas pelos agrupamentos. */
    private function somasAgregadas(): string
    {
        return '
            count(*) as quantidade_lotes,
            sum(l.quantidade_produzida) as volume_produzido,
            sum(coalesce(l.consumo_mp, 0)) as consumo_materia_prima,
            sum(coalesce(l.mp_principal, 0)) as materia_prima_principal,
            sum(coalesce(l.custo_mp, 0)) as custo_materia_prima
        ';
    }

    /**
     * @return array<string, mixed>
     */
    private function montarIndicadores(object $linha): array
    {
        $volume = round((float) $linha->volume_produzido, 4);
        $custoMateriaPrima = round((float) $linha->custo_materia_prima, 2);

        return [
            'quantidade_lotes' => (int) $linha->quantidade_lotes,
            'volume_produzido' => $volume,
            'consumo_materia_prima' => round((float) $linha->consumo_materia_prima, 4),
            'materia_prima_principal' => round((float) $linha->materia_prima_principal, 4),
            ...$this->rendimentoEDesperdicio($volume, (float) $linha->materia_prima_principal),
            'custo_materia_prima' => $custoMateriaPrima,
            'custo_unitario_medio' => $volume > 0 ? round($custoMateriaPrima / $volume, 4) : null,
        ];
    }

    /**
     * @param  Builder<Lote>  $consulta
     */
    private function agregar(Builder $consulta): object
    {
        return DB::query()
            ->fromSub(
                $consulta
                    ->select('lotes.id', 'lotes.quantidade_produzida')
                    ->withSum('materiasPrimas as consumo_mp', 'quantidade_utilizada')
                    ->withSum('materiasPrimasPrincipais as mp_principal', 'quantidade_utilizada'),
                'l'
            )
            ->selectRaw('
                count(*) as quantidade_lotes,
                coalesce(sum(l.quantidade_produzida), 0) as volume_produzido,
                coalesce(sum(l.consumo_mp), 0) as consumo_materia_prima,
                coalesce(sum(l.mp_principal), 0) as materia_prima_principal
            ')
            ->first();
    }

    /**
     * @return array{rendimento_pct: float|null, desperdicio_pct: float|null}
     */
    public function rendimentoEDesperdicio(float $produzido, ?float $materiaPrimaPrincipal): array
    {
        // Sem MP principal (ou com quantidade zero) o indicador nao existe.
        // Devolver null e mais honesto do que devolver 0: a interface mostra
        // "—" em vez de sugerir que o rendimento foi nulo.
        if ($materiaPrimaPrincipal === null || $materiaPrimaPrincipal <= 0) {
            return ['rendimento_pct' => null, 'desperdicio_pct' => null];
        }

        $rendimento = round($produzido / $materiaPrimaPrincipal * 100, 2);

        return [
            'rendimento_pct' => $rendimento,
            // Derivado do rendimento ja arredondado, e nao da formula crua.
            // Arredondar os dois em separado produziria somas como
            // 61,44% + 38,57% = 100,01%, que o gestor leria como erro.
            'desperdicio_pct' => round(100 - $rendimento, 2),
        ];
    }
}
