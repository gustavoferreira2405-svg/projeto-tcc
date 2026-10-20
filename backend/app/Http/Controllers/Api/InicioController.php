<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\EstoqueService;
use App\Support\Decimal;
use BackedEnum;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class InicioController extends Controller
{
    private const ULTIMOS_REGISTROS = 8;

    public function __construct(private readonly EstoqueService $estoque) {}

    public function __invoke(Request $request): JsonResponse
    {
        $usuario = $request->user();
        $agora = CarbonImmutable::now(config('acesso.fuso'));
        $inicioDoDia = $agora->startOfDay()->utc();
        $fimDoDia = $agora->endOfDay()->utc();

        return response()->json([
            'data' => [
                'avisos' => $this->avisos($agora),
                'hoje' => [
                    'data' => $agora->toDateString(),
                    'entradas' => $this->entradasDoDia($inicioDoDia, $fimDoDia),
                    'lotes' => $this->lotesDoDia($inicioDoDia, $fimDoDia),
                    'saidas' => $this->saidasDoDia($inicioDoDia, $fimDoDia),
                ],
                'meus_registros' => $this->meusRegistros($usuario),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function avisos(CarbonImmutable $agora): array
    {
        $alertas = $this->estoque->alertas();
        $diasParada = (int) config('acesso.entrada_parada_dias');
        $limiteParada = $agora->subDays($diasParada)->toDateString();

        $jaAvisadas = array_column($alertas['vencendo'], 'recebimento_id');

        $paradas = array_values(array_filter(
            $this->estoque->saldoPorLote(somenteComSaldo: true),
            fn (array $linha) => (float) $linha['quantidade_consumida'] === 0.0
                && $linha['data_recebimento'] !== null
                && $linha['data_recebimento'] <= $limiteParada
                && ! in_array($linha['recebimento_id'], $jaAvisadas, true),
        ));

        return [
            'materia_prima_vencendo' => array_map(fn (array $linha) => [
                'recebimento_id' => $linha['recebimento_id'],
                'numero_lote' => $linha['numero_lote'],
                'materia_prima' => $linha['materia_prima'],
                'saldo' => Decimal::quantidade($linha['saldo']),
                'data_validade' => $linha['data_validade'],
                'dias_para_vencer' => $linha['dias_para_vencer'],
            ], $alertas['vencendo']),
            'produto_vencendo' => array_map(fn (array $linha) => [
                'lote_id' => $linha['lote_id'],
                'codigo_lote' => $linha['codigo_lote'],
                'produto' => $linha['produto'],
                'unidade_medida' => $linha['unidade_medida'],
                'saldo' => Decimal::quantidade($linha['saldo']),
                'data_validade' => $linha['data_validade'],
                'dias_para_vencer' => $linha['dias_para_vencer'],
            ], $alertas['produto_vencendo']),
            'entradas_paradas' => array_map(fn (array $linha) => [
                'recebimento_id' => $linha['recebimento_id'],
                'numero_lote' => $linha['numero_lote'],
                'materia_prima' => $linha['materia_prima'],
                'saldo' => Decimal::quantidade($linha['saldo']),
                'data_recebimento' => $linha['data_recebimento'],
                'dias_parada' => (int) CarbonImmutable::parse($linha['data_recebimento'], config('acesso.fuso'))
                    ->startOfDay()
                    ->diffInDays($agora->startOfDay()),
            ], $paradas),
            'dias_para_alerta_de_validade' => $alertas['dias_para_alerta_de_validade'],
            'dias_para_entrada_parada' => $diasParada,
        ];
    }

    /** @return array<string, mixed> */
    private function entradasDoDia(CarbonImmutable $inicio, CarbonImmutable $fim): array
    {
        $entradas = Recebimento::query()
            ->whereBetween('created_at', [$inicio, $fim])
            ->with('materiaPrima:id,unidade_medida')
            ->get(['id', 'materia_prima_id', 'quantidade_recebida']);

        return $this->resumir($entradas, fn (Recebimento $r) => [$r->materiaPrima?->unidade_medida, $r->quantidade_recebida]);
    }

    /** @return array<string, mixed> */
    private function lotesDoDia(CarbonImmutable $inicio, CarbonImmutable $fim): array
    {
        $lotes = Lote::query()
            ->whereBetween('created_at', [$inicio, $fim])
            ->get(['id', 'quantidade_produzida', 'unidade_medida']);

        return $this->resumir($lotes, fn (Lote $l) => [$l->unidade_medida, $l->quantidade_produzida]);
    }

    /** @return array<string, mixed> */
    private function saidasDoDia(CarbonImmutable $inicio, CarbonImmutable $fim): array
    {
        $expedicoes = Expedicao::query()->whereBetween('created_at', [$inicio, $fim])->pluck('id');

        $itens = ExpedicaoItem::query()
            ->whereIn('expedicao_id', $expedicoes)
            ->with(['lote' => fn ($q) => $q->withTrashed()->select('id', 'unidade_medida')])
            ->get(['id', 'expedicao_id', 'lote_id', 'quantidade']);

        return [
            ...$this->resumir($itens, fn (ExpedicaoItem $i) => [$i->lote?->unidade_medida, $i->quantidade]),
            'quantidade' => $expedicoes->count(),
        ];
    }

    /**
     * @param  Collection<int, mixed>  $registros
     * @param  callable(mixed): array{0: mixed, 1: mixed}  $unidadeEQuantidade
     * @return array<string, mixed>
     */
    private function resumir(Collection $registros, callable $unidadeEQuantidade): array
    {
        $porUnidade = [];

        foreach ($registros as $registro) {
            [$unidade, $quantidade] = $unidadeEQuantidade($registro);
            $chave = $unidade instanceof BackedEnum ? (string) $unidade->value : (string) $unidade;
            $porUnidade[$chave] = ($porUnidade[$chave] ?? 0) + (float) $quantidade;
        }

        ksort($porUnidade);

        return [
            'quantidade' => $registros->count(),
            'por_unidade' => array_map(
                fn (string $unidade, float $total) => ['unidade_medida' => $unidade, 'total' => Decimal::quantidade($total)],
                array_keys($porUnidade),
                array_values($porUnidade),
            ),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function meusRegistros(User $usuario): array
    {
        $entradas = Recebimento::query()
            ->where('user_id', $usuario->id)
            ->with('materiaPrima:id,nome,unidade_medida')
            ->latest('created_at')
            ->limit(self::ULTIMOS_REGISTROS)
            ->get()
            ->map(fn (Recebimento $r) => [
                'tipo' => 'entrada',
                'id' => $r->id,
                'descricao' => $r->materiaPrima?->nome,
                'referencia' => $r->numero_lote,
                'quantidade' => Decimal::quantidade($r->quantidade_recebida),
                'unidade_medida' => $r->materiaPrima?->unidade_medida,
                'registrado_em' => $r->created_at?->toIso8601String(),
                'pode_corrigir' => $usuario->can('update', $r),
            ]);

        $lotes = Lote::query()
            ->where('user_id', $usuario->id)
            ->with('produto:id,nome')
            ->latest('created_at')
            ->limit(self::ULTIMOS_REGISTROS)
            ->get()
            ->map(fn (Lote $l) => [
                'tipo' => 'lote',
                'id' => $l->id,
                'descricao' => $l->produto?->nome,
                'referencia' => $l->codigo_lote,
                'quantidade' => Decimal::quantidade($l->quantidade_produzida),
                'unidade_medida' => $l->unidade_medida,
                'registrado_em' => $l->created_at?->toIso8601String(),
                'pode_corrigir' => $usuario->can('update', $l),
            ]);

        $saidas = Expedicao::query()
            ->where('user_id', $usuario->id)
            ->with('cliente:id,nome')
            ->withCount('itens')
            ->latest('created_at')
            ->limit(self::ULTIMOS_REGISTROS)
            ->get()
            ->map(fn (Expedicao $e) => [
                'tipo' => 'saida',
                'id' => $e->id,
                'descricao' => $e->cliente?->nome,
                'referencia' => $e->documento_fiscal,
                'quantidade' => (string) $e->itens_count,
                'unidade_medida' => $e->itens_count === 1 ? 'lote' : 'lotes',
                'registrado_em' => $e->created_at?->toIso8601String(),
                'pode_corrigir' => $usuario->can('update', $e),
            ]);

        return $entradas->concat($lotes)->concat($saidas)
            ->sortByDesc('registrado_em')
            ->take(self::ULTIMOS_REGISTROS)
            ->values()
            ->all();
    }
}
