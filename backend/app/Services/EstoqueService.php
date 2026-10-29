<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Support\FiltroDeLotes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EstoqueService
{
    public const DIAS_PARA_ALERTA_DE_VALIDADE = 30;

    public const DIAS_MAXIMO_DE_ALERTA = 365;

    public function __construct(private readonly ProdutoAcabadoService $produtoAcabado) {}

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<int, array<string, mixed>>
     */
    public function saldoPorMateriaPrima(array $filtros = []): array
    {
        $linhas = MateriaPrima::query()
            ->when(
                filled($filtros['busca'] ?? null),
                fn ($q) => $q->busca($filtros['busca']),
            )
            ->when(
                filled($filtros['ativo'] ?? null),
                fn ($q) => $q->where('ativo', filter_var($filtros['ativo'], FILTER_VALIDATE_BOOLEAN)),
            )

            ->withSum('recebimentos as total_recebido', 'quantidade_recebida')
            ->withSum('consumos as total_consumido', 'quantidade_utilizada')

            ->withCount(['recebimentos as recebimentos_sem_quantidade' => fn ($q) => $q->whereNull('quantidade_recebida')])
            ->orderBy('nome')
            ->get();

        return $linhas->map(function (MateriaPrima $materiaPrima) {
            $recebido = (float) ($materiaPrima->total_recebido ?? 0);
            $consumido = (float) ($materiaPrima->total_consumido ?? 0);
            $saldo = round($recebido - $consumido, 4);
            $minimo = $materiaPrima->estoque_minimo === null
                ? null
                : (float) $materiaPrima->estoque_minimo;

            return [
                'materia_prima_id' => $materiaPrima->id,
                'nome' => $materiaPrima->nome,
                'unidade_medida' => $materiaPrima->unidade_medida,
                'ativo' => $materiaPrima->ativo,
                'total_recebido' => round($recebido, 4),
                'total_consumido' => round($consumido, 4),
                'saldo' => $saldo,
                'estoque_minimo' => $minimo,
                'abaixo_do_minimo' => $minimo !== null && $saldo < $minimo,

                'saldo_incompleto' => $materiaPrima->recebimentos_sem_quantidade > 0,
                'recebimentos_sem_quantidade' => $materiaPrima->recebimentos_sem_quantidade,
            ];
        })->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function saldoPorLote(?int $materiaPrimaId = null, bool $somenteComSaldo = false): array
    {
        $recebimentos = Recebimento::query()
            ->when($materiaPrimaId, fn ($q) => $q->where('materia_prima_id', $materiaPrimaId))
            ->when($somenteComSaldo, fn ($q) => $q->comSaldo())
            ->with(['materiaPrima', 'fornecedor'])
            ->withSum('consumos as total_consumido', 'quantidade_utilizada')
            ->orderByRaw('data_validade asc nulls last')
            ->orderBy('data_recebimento')
            ->get();

        return $recebimentos->map(function (Recebimento $recebimento) {
            $recebido = $recebimento->quantidade_recebida === null
                ? null
                : (float) $recebimento->quantidade_recebida;
            $consumido = round((float) ($recebimento->total_consumido ?? 0), 4);

            return [
                'recebimento_id' => $recebimento->id,
                'codigo' => $recebimento->codigo,
                'numero_lote' => $recebimento->numero_lote,
                'materia_prima' => [
                    'id' => $recebimento->materiaPrima->id,
                    'nome' => $recebimento->materiaPrima->nome,
                    'unidade_medida' => $recebimento->materiaPrima->unidade_medida,
                ],
                'fornecedor' => $recebimento->fornecedor?->nome,
                'procedencia' => $recebimento->procedencia,
                'quantidade_recebida' => $recebido,
                'quantidade_consumida' => $consumido,
                'saldo' => $recebido === null ? null : round($recebido - $consumido, 4),
                'data_recebimento' => $recebimento->data_recebimento?->toDateString(),
                'data_validade' => $recebimento->data_validade?->toDateString(),
                'dias_para_vencer' => $this->diasParaVencer($recebimento),
            ];
        })->all();
    }

    /** @return array<string, mixed> */
    public function alertas(?int $diasParaAlerta = null): array
    {
        $diasParaAlerta ??= self::DIAS_PARA_ALERTA_DE_VALIDADE;

        $abaixoDoMinimo = array_values(array_filter(
            $this->saldoPorMateriaPrima(['ativo' => true]),
            fn (array $linha) => $linha['abaixo_do_minimo'],
        ));

        $vencendo = array_values(array_filter(
            $this->saldoPorLote(somenteComSaldo: true),
            function (array $lote) use ($diasParaAlerta) {
                $dias = $lote['dias_para_vencer'];

                return $dias !== null && $dias <= $diasParaAlerta;
            },
        ));

        $produtoVencendo = $this->produtoAcabadoVencendo($diasParaAlerta);

        return [
            'abaixo_do_minimo' => $abaixoDoMinimo,
            'vencendo' => $vencendo,
            'produto_vencendo' => $produtoVencendo,
            'total' => count($abaixoDoMinimo) + count($vencendo) + count($produtoVencendo),
            'dias_para_alerta_de_validade' => $diasParaAlerta,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function produtoAcabadoVencendo(int $diasParaAlerta): array
    {
        $hoje = Carbon::today();

        return $this->produtoAcabado->lotesComSaldo()
            ->whereNotNull('lotes.data_validade')
            ->whereDate('lotes.data_validade', '<=', $hoje->copy()->addDays($diasParaAlerta))
            ->get()
            ->map(fn (Lote $lote) => [
                'lote_id' => $lote->id,
                'codigo_lote' => $lote->codigo_lote,
                'produto' => ['id' => $lote->produto->id, 'nome' => $lote->produto->nome],
                'unidade_medida' => $lote->unidade_medida,
                'saldo' => $lote->saldoDeProduto(),
                'data_validade' => $lote->data_validade->toDateString(),
                'dias_para_vencer' => (int) $hoje->diffInDays($lote->data_validade, false),
            ])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function giroDoPeriodo(FiltroDeLotes $filtro): array
    {
        $consumoDoPeriodo = DB::table('lote_materias_primas as c')
            ->joinSub($filtro->consulta()->select('lotes.id'), 'l', 'l.id', '=', 'c.lote_id')
            ->selectRaw('c.materia_prima_id, sum(c.quantidade_utilizada) as consumo')
            ->groupBy('c.materia_prima_id')
            ->pluck('consumo', 'materia_prima_id');

        return collect($this->saldoPorMateriaPrima())
            ->map(function (array $linha) use ($consumoDoPeriodo) {
                $consumo = round((float) ($consumoDoPeriodo[$linha['materia_prima_id']] ?? 0), 4);
                $saldoAtual = $linha['saldo'];
                $saldoMedio = ($saldoAtual + ($saldoAtual + $consumo)) / 2;

                return [
                    ...$linha,
                    'consumo_periodo' => $consumo,
                    'saldo_medio' => round($saldoMedio, 4),

                    'giro' => $saldoMedio > 0 ? round($consumo / $saldoMedio, 2) : null,
                ];
            })
            ->filter(fn (array $linha) => $linha['consumo_periodo'] > 0 || $linha['saldo'] != 0)
            ->values()
            ->all();
    }

    private function diasParaVencer(Recebimento $recebimento): ?int
    {
        if ($recebimento->data_validade === null) {
            return null;
        }

        return (int) Carbon::today()->diffInDays($recebimento->data_validade, false);
    }
}
