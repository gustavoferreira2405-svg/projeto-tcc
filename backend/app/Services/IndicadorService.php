<?php

namespace App\Services;

use App\Models\Expedicao;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Support\FiltroDeLotes;
use App\Support\LugaresDoComparativo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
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
     * @return array{itens: list<array<string, mixed>>, outros: array<string, mixed>|null, total_itens: int, medida: string|null, unidade_da_medida: string|null, destacados: int, ordenar_por: string}
     */
    public function comparativo(FiltroDeLotes $filtro, string $agruparPor, string $ordenarPor = LugaresDoComparativo::ORDENAR_POR_PADRAO): array
    {
        $lugares = (int) config('painel.lugares');

        if ($agruparPor === 'produto') {
            $escolha = LugaresDoComparativo::escolher($this->produtosDoPeriodo($filtro), $lugares);
            $itens = array_column($escolha['escolhidos'], 'item');
            $resto = array_column($escolha['resto'], 'item');
        } else {
            $todos = $agruparPor === 'lote' ? $this->itensPorLote($filtro) : $this->itensPorMateriaPrima($filtro);
            $escolha = LugaresDoComparativo::maiores($todos, $ordenarPor, $lugares)
                + ['medida' => null, 'unidade_da_medida' => null, 'destacados' => 0];
            $itens = $escolha['escolhidos'];
            $resto = $escolha['resto'];
        }

        return [
            'itens' => array_map(fn (array $item) => Arr::except($item, '_somas'), LugaresDoComparativo::ordenar($itens, $ordenarPor)),
            'outros' => $this->outros($resto, [...$itens, ...$resto], $agruparPor),
            'total_itens' => $escolha['total_itens'],
            'medida' => $escolha['medida'],
            'unidade_da_medida' => $escolha['unidade_da_medida'],
            'destacados' => $escolha['destacados'],
            'ordenar_por' => $ordenarPor,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function produtosDoPeriodo(FiltroDeLotes $filtro): array
    {
        $saiu = $this->saiuPorProduto($filtro);

        $comLote = DB::query()
            ->fromSub($this->lotesComSomas($filtro), 'l')
            ->join('produtos', 'produtos.id', '=', 'l.produto_id')
            ->selectRaw('produtos.id as id, produtos.nome as rotulo, produtos.unidade_medida as unidade_medida, produtos.destaque as destaque')
            ->selectRaw($this->somasAgregadas())
            ->groupBy('produtos.id', 'produtos.nome', 'produtos.unidade_medida', 'produtos.destaque')
            ->get()
            ->map(fn (object $linha) => [
                'rotulo' => $linha->rotulo,
                'unidade_medida' => $linha->unidade_medida,
                'destaque' => (bool) $linha->destaque,
                'tem_lote' => true,
                'custo' => (float) $linha->custo_materia_prima,
                'saiu_quantidade' => $saiu[(int) $linha->id]['quantidade'] ?? 0.0,
                'saiu_reais' => $saiu[(int) $linha->id]['reais'] ?? 0.0,
                'item' => [...$this->item($linha), 'destaque' => (bool) $linha->destaque, 'sem_lote_no_periodo' => false],
            ])
            ->all();

        return [...$comLote, ...$this->destacadosSemLote($filtro, array_column(array_column($comLote, 'item'), 'id'))];
    }

    /**
     * @param  list<int>  $comLote
     * @return list<array<string, mixed>>
     */
    private function destacadosSemLote(FiltroDeLotes $filtro, array $comLote): array
    {
        $filtros = $filtro->comoArray();

        if (isset($filtros['lote_id'])) {
            return [];
        }

        return Produto::query()
            ->emDestaque()
            ->whereNotIn('id', $comLote)
            ->when($filtros['produto_id'] ?? null, fn ($consulta, $produto) => $consulta->whereKey($produto))
            ->orderBy('nome')
            ->get(['id', 'nome', 'unidade_medida'])
            ->map(fn (Produto $produto) => [
                'rotulo' => $produto->nome,
                'unidade_medida' => $produto->unidade_medida,
                'destaque' => true,
                'tem_lote' => false,
                'custo' => 0.0,
                'saiu_quantidade' => 0.0,
                'saiu_reais' => 0.0,
                'item' => [
                    'id' => $produto->id,
                    'rotulo' => $produto->nome,
                    'unidade_medida' => $produto->unidade_medida,
                    ...$this->semIndicadoresDeProducao(['quantidade_lotes' => 0, 'consumo_materia_prima' => null, 'custo_materia_prima' => null]),
                    'destaque' => true,
                    'sem_lote_no_periodo' => true,
                    '_somas' => array_fill_keys(LugaresDoComparativo::SOMAVEIS, 0.0),
                ],
            ])
            ->all();
    }

    /** @return array<int, array{quantidade: float, reais: float}> */
    private function saiuPorProduto(FiltroDeLotes $filtro): array
    {
        $filtros = $filtro->comoArray();
        $custoDoLote = LoteMateriaPrima::query()
            ->selectRaw('lote_id, sum(custo_total) as custo')
            ->groupBy('lote_id');

        return Expedicao::query()
            ->join('expedicao_itens', 'expedicao_itens.expedicao_id', '=', 'expedicoes.id')
            ->join('lotes', 'lotes.id', '=', 'expedicao_itens.lote_id')
            ->leftJoinSub($custoDoLote, 'custos', 'custos.lote_id', '=', 'lotes.id')
            ->whereNull('lotes.deleted_at')
            ->when($filtros['data_inicio'] ?? null, fn ($consulta, $data) => $consulta->whereDate('expedicoes.data_expedicao', '>=', $data))
            ->when($filtros['data_fim'] ?? null, fn ($consulta, $data) => $consulta->whereDate('expedicoes.data_expedicao', '<=', $data))
            ->when($filtros['produto_id'] ?? null, fn ($consulta, $produto) => $consulta->where('lotes.produto_id', $produto))
            ->when($filtro->emDestaque(), fn ($consulta) => $consulta->whereIn('lotes.produto_id', Produto::query()->emDestaque()->select('id')))
            ->groupBy('lotes.produto_id')
            ->selectRaw('lotes.produto_id, sum(expedicao_itens.quantidade) as quantidade')
            ->selectRaw('sum(expedicao_itens.quantidade * coalesce(custos.custo, 0) / nullif(lotes.quantidade_produzida, 0)) as reais')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $linha) => [
                (int) $linha->produto_id => ['quantidade' => (float) $linha->quantidade, 'reais' => (float) $linha->reais],
            ])
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function itensPorLote(FiltroDeLotes $filtro): array
    {
        return DB::query()
            ->fromSub($this->lotesComSomas($filtro), 'l')
            ->join('produtos', 'produtos.id', '=', 'l.produto_id')
            ->selectRaw('l.id as id, l.codigo_lote as rotulo, produtos.unidade_medida as unidade_medida')
            ->selectRaw($this->somasAgregadas())
            ->groupBy('l.id', 'l.codigo_lote', 'produtos.unidade_medida')
            ->get()
            ->map(fn (object $linha) => $this->item($linha))
            ->all();
    }

    /** @return list<array<string, mixed>> */
    private function itensPorMateriaPrima(FiltroDeLotes $filtro): array
    {
        return LoteMateriaPrima::query()
            ->whereHas('lote', $filtro->paraRelacaoLote())
            ->join('materias_primas', 'materias_primas.id', '=', 'lote_materias_primas.materia_prima_id')
            ->selectRaw('materias_primas.id, materias_primas.nome as rotulo, materias_primas.unidade_medida')
            ->selectRaw('count(distinct lote_materias_primas.lote_id) as quantidade_lotes')
            ->selectRaw('sum(lote_materias_primas.quantidade_utilizada) as consumo_materia_prima')
            ->selectRaw('sum(lote_materias_primas.custo_total) as custo_materia_prima')
            ->groupBy('materias_primas.id', 'materias_primas.nome', 'materias_primas.unidade_medida')
            ->toBase()
            ->get()
            ->map(fn (object $linha) => [
                'id' => (int) $linha->id,
                'rotulo' => $linha->rotulo,
                'unidade_medida' => $linha->unidade_medida,
                ...$this->semIndicadoresDeProducao([
                    'quantidade_lotes' => (int) $linha->quantidade_lotes,
                    'consumo_materia_prima' => round((float) $linha->consumo_materia_prima, 4),
                    'custo_materia_prima' => round((float) $linha->custo_materia_prima, 2),
                ]),
                '_somas' => [
                    'quantidade_lotes' => (int) $linha->quantidade_lotes,
                    'volume_produzido' => 0.0,
                    'consumo_materia_prima' => (float) $linha->consumo_materia_prima,
                    'materia_prima_principal' => 0.0,
                    'custo_materia_prima' => (float) $linha->custo_materia_prima,
                ],
            ])
            ->all();
    }

    /** @return array<string, mixed> */
    private function item(object $linha): array
    {
        return [
            'id' => (int) $linha->id,
            'rotulo' => $linha->rotulo,
            'unidade_medida' => $linha->unidade_medida,
            ...$this->montarIndicadores($linha),
            '_somas' => [
                'quantidade_lotes' => (int) $linha->quantidade_lotes,
                'volume_produzido' => (float) $linha->volume_produzido,
                'consumo_materia_prima' => (float) $linha->consumo_materia_prima,
                'materia_prima_principal' => (float) $linha->materia_prima_principal,
                'custo_materia_prima' => (float) $linha->custo_materia_prima,
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $resto
     * @param  list<array<string, mixed>>  $todos
     * @return array<string, mixed>|null
     */
    private function outros(array $resto, array $todos, string $agruparPor): ?array
    {
        if ($resto === []) {
            return null;
        }

        $somas = $this->somar(array_column($resto, '_somas'));
        $total = $this->somar(array_column($todos, '_somas'));
        $unidades = array_values(array_unique(array_column($resto, 'unidade_medida')));
        $misturadas = count($unidades) > 1;

        $indicadores = $this->montarIndicadores((object) $somas);

        if ($agruparPor === 'materia_prima') {
            $indicadores = $this->semIndicadoresDeProducao([
                'quantidade_lotes' => null,
                'consumo_materia_prima' => $indicadores['consumo_materia_prima'],
                'custo_materia_prima' => $indicadores['custo_materia_prima'],
            ]);
        }

        if ($misturadas) {
            $indicadores = [
                ...$indicadores,
                ...array_fill_keys(['volume_produzido', 'consumo_materia_prima', 'materia_prima_principal', 'rendimento_pct', 'desperdicio_pct', 'custo_unitario_medio'], null),
            ];
        }

        $participacao = [];

        foreach (LugaresDoComparativo::SOMAVEIS as $campo) {
            if ($indicadores[$campo] !== null && $total[$campo] > 0) {
                $participacao[$campo] = round($somas[$campo] / $total[$campo] * 100, 1);
            }
        }

        return [
            'quantidade' => count($resto),
            'rotulo' => $this->rotuloDosOutros(count($resto), $agruparPor),
            'unidade_medida' => $misturadas ? null : ($unidades[0] ?? null),
            'unidades_misturadas' => $misturadas,
            ...$indicadores,
            'participacao_pct' => $participacao,
        ];
    }

    private function rotuloDosOutros(int $quantidade, string $agruparPor): string
    {
        [$singular, $plural, $feminino] = match ($agruparPor) {
            'lote' => ['lote', 'lotes', false],
            'materia_prima' => ['matéria-prima', 'matérias-primas', true],
            default => ['produto', 'produtos', false],
        };

        if ($quantidade === 1) {
            return ($feminino ? 'Outra ' : 'Outro ').$singular;
        }

        return ($feminino ? 'Outras ' : 'Outros ').$quantidade.' '.$plural;
    }

    /**
     * @param  list<array<string, float|int>>  $somas
     * @return array<string, float>
     */
    private function somar(array $somas): array
    {
        $resultado = array_fill_keys(LugaresDoComparativo::SOMAVEIS, 0.0);

        foreach ($somas as $linha) {
            foreach (LugaresDoComparativo::SOMAVEIS as $campo) {
                $resultado[$campo] += (float) $linha[$campo];
            }
        }

        return $resultado;
    }

    /**
     * @param  array{quantidade_lotes: int|null, consumo_materia_prima: float|null, custo_materia_prima: float|null}  $valores
     * @return array<string, mixed>
     */
    private function semIndicadoresDeProducao(array $valores): array
    {
        return [
            'quantidade_lotes' => $valores['quantidade_lotes'],
            'volume_produzido' => null,
            'consumo_materia_prima' => $valores['consumo_materia_prima'],
            'materia_prima_principal' => null,
            'rendimento_pct' => null,
            'desperdicio_pct' => null,
            'custo_materia_prima' => $valores['custo_materia_prima'],
            'custo_unitario_medio' => null,
        ];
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
