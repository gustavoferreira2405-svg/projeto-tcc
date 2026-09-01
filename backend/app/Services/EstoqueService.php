<?php

namespace App\Services;

use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Support\FiltroDeLotes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Estoque de materia-prima, DERIVADO do cruzamento entre dois registros
 * operacionais: o recebimento e o consumo lancado no lote de producao.
 *
 *     saldo = quantidade_recebida - SOMA(quantidade_utilizada)
 *
 * Nao existe tabela de movimentacao nem lancamento de entrada e saida. A saida
 * e o proprio consumo ja registrado no lote; a entrada e o recebimento. Por
 * isso nao ha como o saldo divergir da producao: ele nao e um numero mantido
 * em paralelo, e uma conta feita sobre os mesmos dados.
 *
 * ESCOPO: apenas materia-prima. Estoque de produto acabado exigiria registrar
 * a expedicao — a saida do produto da fabrica — que esta fora do escopo do
 * trabalho. Sem ela o saldo de produto acabado so cresceria, o que seria pior
 * do que nao ter o numero.
 */
class EstoqueService
{
    /** Um lote a menos de 30 dias do vencimento merece atencao. */
    private const DIAS_PARA_ALERTA_DE_VALIDADE = 30;

    /**
     * Saldo por materia-prima, com o alerta de minimo resolvido.
     *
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
            // Somas por subconsulta: carregar recebimentos e consumos em
            // memoria para somar duas colunas seria desperdicio.
            ->withSum('recebimentos as total_recebido', 'quantidade_recebida')
            ->withSum('consumos as total_consumido', 'quantidade_utilizada')
            // Lotes cuja quantidade recebida e desconhecida (reconstituidos do
            // historico) tornam o saldo da materia-prima incerto — a interface
            // precisa saber disso para nao apresentar um numero como se fosse
            // completo.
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
                // Sinaliza que parte das entregas nao tem quantidade conhecida,
                // entao o saldo acima e um piso, nao o numero exato.
                'saldo_incompleto' => $materiaPrima->recebimentos_sem_quantidade > 0,
                'recebimentos_sem_quantidade' => $materiaPrima->recebimentos_sem_quantidade,
            ];
        })->all();
    }

    /**
     * Saldo lote a lote de uma materia-prima. E a visao que responde
     * "de qual entrega ainda tenho sobra, e qual vence primeiro".
     *
     * @return array<int, array<string, mixed>>
     */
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

    /**
     * Lotes que exigem atencao agora: abaixo do minimo ou perto de vencer.
     *
     * @return array<string, mixed>
     */
    public function alertas(): array
    {
        $abaixoDoMinimo = array_values(array_filter(
            $this->saldoPorMateriaPrima(['ativo' => true]),
            fn (array $linha) => $linha['abaixo_do_minimo'],
        ));

        // Vencendo: so faz sentido avisar sobre lote que ainda tem sobra.
        $vencendo = array_values(array_filter(
            $this->saldoPorLote(somenteComSaldo: true),
            function (array $lote) {
                $dias = $lote['dias_para_vencer'];

                return $dias !== null && $dias <= self::DIAS_PARA_ALERTA_DE_VALIDADE;
            },
        ));

        return [
            'abaixo_do_minimo' => $abaixoDoMinimo,
            'vencendo' => $vencendo,
            'total' => count($abaixoDoMinimo) + count($vencendo),
            'dias_para_alerta_de_validade' => self::DIAS_PARA_ALERTA_DE_VALIDADE,
        ];
    }

    /**
     * Giro de estoque do periodo: quantas vezes o estoque se renovou.
     *
     *     giro = consumo do periodo / saldo medio
     *
     * O saldo medio e aproximado pela media entre o saldo atual e o saldo que
     * havia no inicio do periodo (saldo atual + consumo do periodo). E a
     * aproximacao usual quando nao se guarda o historico de saldos diarios —
     * e guardar esse historico exigiria a tabela de movimentacoes que este
     * sistema deliberadamente nao tem.
     *
     * @return array<int, array<string, mixed>>
     */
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
                    // Sem saldo medio positivo o giro nao existe; devolver zero
                    // sugeriria estoque parado, que e outra afirmacao.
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
