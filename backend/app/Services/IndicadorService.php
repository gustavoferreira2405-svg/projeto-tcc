<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Support\FiltroDeLotes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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
        $quantidadePrincipal = $principal
            ? round($lote->materiasPrimas
                ->where('materia_prima_id', $principal->materia_prima_id)
                ->sum(fn ($mp) => (float) $mp->quantidade_utilizada), 4)
            : null;

        return [
            'quantidade_produzida' => $quantidadeProduzida,
            'materia_prima_principal' => $quantidadePrincipal,

            'consumo_materia_prima' => round(
                $lote->materiasPrimas->sum(fn ($mp) => (float) $mp->quantidade_utilizada),
                4
            ),
            ...$this->rendimentoEDesperdicio($quantidadeProduzida, $quantidadePrincipal),
        ];
    }

    /** @return array<string, mixed> */
    public function resumo(FiltroDeLotes $filtro): array
    {
        $agregado = $this->agregar($filtro->consulta());
        $custos = $this->custos->resumoDoPeriodo($filtro);

        $unidades = $filtro->consulta()
            ->distinct()
            ->orderBy('unidade_medida')
            ->pluck('unidade_medida');

        return [
            'quantidade_lotes' => (int) $agregado->quantidade_lotes,

            'volume_produzido' => round((float) $agregado->volume_produzido, 4),
            'consumo_materia_prima' => round((float) $agregado->consumo_materia_prima, 4),
            'materia_prima_principal' => round((float) $agregado->materia_prima_principal, 4),

            ...$this->rendimentoEDesperdicio(
                (float) $agregado->volume_produzido,
                (float) $agregado->materia_prima_principal,
            ),

            'custo_materia_prima' => $custos['custo_materia_prima'],
            'custo_unitario_medio' => $custos['custo_unitario_medio'],
            'unidade_medida' => $unidades->count() === 1 ? $unidades->first() : null,
            'unidades_distintas' => $unidades->count(),
        ];
    }

    /**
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

        $linhas = $agruparPor === 'lote'
            ? $consulta->orderByDesc('volume_produzido')->limit($limite)->get()
            : $consulta->orderBy('rotulo')->get();

        return $linhas->map(fn ($linha) => [
            'id' => (int) $linha->id,
            'rotulo' => $linha->rotulo,
            ...$this->montarIndicadores($linha),
        ])->all();
    }

    /** @return array<int, array<string, mixed>> */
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

    /** @return Builder<Lote> */
    private function lotesComSomas(FiltroDeLotes $filtro): Builder
    {
        return $filtro->consulta()
            ->select('lotes.id', 'lotes.codigo_lote', 'lotes.produto_id', 'lotes.data_fabricacao', 'lotes.quantidade_produzida')
            ->withSum('materiasPrimas as consumo_mp', 'quantidade_utilizada')
            ->withSum('materiasPrimasPrincipais as mp_principal', 'quantidade_utilizada')
            ->withSum('materiasPrimas as custo_mp', 'custo_total');
    }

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

    /** @return array<string, mixed> */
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

    /** @param  Builder<Lote>  $consulta */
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

    /** @return array{rendimento_pct: float|null, desperdicio_pct: float|null} */
    public function rendimentoEDesperdicio(float $produzido, ?float $materiaPrimaPrincipal): array
    {
        if ($materiaPrimaPrincipal === null || $materiaPrimaPrincipal <= 0) {
            return ['rendimento_pct' => null, 'desperdicio_pct' => null];
        }

        $rendimento = round($produzido / $materiaPrimaPrincipal * 100, 2);

        return [
            'rendimento_pct' => $rendimento,

            'desperdicio_pct' => round(100 - $rendimento, 2),
        ];
    }
}
