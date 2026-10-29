<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\ExpedicaoItem;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Support\BuscaSemAcento;
use App\Support\Decimal;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OpcoesDeBuscaController extends Controller
{
    private const LIMITE_PADRAO = 20;

    private const LIMITE_MAXIMO = 50;

    public function produtos(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Produto::class);
        $filtros = $request->validate(['ativos' => ['nullable', 'boolean']]);

        return $this->responder(
            $request,
            Produto::query(),
            fn (Builder $q) => $q->when($filtros['ativos'] ?? false, fn (Builder $a) => $a->where('ativo', true)),
            ['nome'],
            fn (Builder $q) => $q->orderBy('nome'),
            fn (Produto $produto) => [
                'id' => $produto->id,
                'nome' => $produto->nome,
                'unidade_medida' => $produto->unidade_medida,
                'ativo' => $produto->ativo,
            ],
        );
    }

    public function materiasPrimas(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MateriaPrima::class);
        $filtros = $request->validate(['ativos' => ['nullable', 'boolean']]);

        return $this->responder(
            $request,
            MateriaPrima::query(),
            fn (Builder $q) => $q->when($filtros['ativos'] ?? false, fn (Builder $a) => $a->where('ativo', true)),
            ['nome'],
            fn (Builder $q) => $q->orderBy('nome'),
            fn (MateriaPrima $materiaPrima) => [
                'id' => $materiaPrima->id,
                'nome' => $materiaPrima->nome,
                'unidade_medida' => $materiaPrima->unidade_medida,
                'ativo' => $materiaPrima->ativo,
            ],
        );
    }

    public function fornecedores(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Fornecedor::class);

        return $this->responder(
            $request,
            Fornecedor::query(),
            fn (Builder $q) => $q,
            ['nome', 'documento'],
            fn (Builder $q) => $q->orderBy('nome'),
            fn (Fornecedor $fornecedor) => [
                'id' => $fornecedor->id,
                'nome' => $fornecedor->nome,
                'documento' => $fornecedor->documento,
            ],
        );
    }

    public function clientes(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Cliente::class);
        $filtros = $request->validate(['ativos' => ['nullable', 'boolean']]);

        return $this->responder(
            $request,
            Cliente::query(),
            fn (Builder $q) => $q->when($filtros['ativos'] ?? false, fn (Builder $a) => $a->where('ativo', true)),
            ['nome', 'documento', 'municipio'],
            fn (Builder $q) => $q->orderBy('nome'),
            fn (Cliente $cliente) => [
                'id' => $cliente->id,
                'nome' => $cliente->nome,
                'documento' => $cliente->documento,
                'localidade' => $cliente->localidade(),
                'ativo' => $cliente->ativo,
            ],
        );
    }

    public function recebimentos(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Recebimento::class);
        $filtros = $request->validate([
            'materia_prima_id' => ['nullable', 'integer', EmpresaAtual::existe('materias_primas')],
            'com_saldo' => ['nullable', 'boolean'],
            'lote_id' => ['nullable', 'integer', EmpresaAtual::existe('lotes')],
            'validos_em' => ['nullable', 'date'],
        ]);

        $loteEmEdicao = $filtros['lote_id'] ?? null;
        $consumido = LoteMateriaPrima::query()
            ->selectRaw('coalesce(sum(quantidade_utilizada), 0)')
            ->whereColumn('lote_materias_primas.recebimento_id', 'recebimentos.id')
            ->whereHas('lote')
            ->when($loteEmEdicao, fn (Builder $q) => $q->where('lote_materias_primas.lote_id', '!=', $loteEmEdicao));

        $veCustos = (bool) $request->user()?->can('ver-custos');

        return $this->responder(
            $request,
            Recebimento::query()
                ->select('recebimentos.*')
                ->selectSub($consumido, 'consumido')
                ->with(['materiaPrima', 'fornecedor']),
            fn (Builder $q) => $q
                ->when($filtros['materia_prima_id'] ?? null, fn (Builder $m, $id) => $m->where('recebimentos.materia_prima_id', $id))
                ->when($filtros['com_saldo'] ?? false, fn (Builder $s) => $s
                    ->whereNotNull('recebimentos.quantidade_recebida')
                    ->where('recebimentos.quantidade_recebida', '>', $consumido)),
            ['codigo', 'numero_lote', 'procedencia', 'documento_fiscal', 'materiaPrima.nome', 'fornecedor.nome'],
            fn (Builder $q) => $q
                ->orderByRaw('recebimentos.data_validade asc nulls last')
                ->orderByDesc('recebimentos.data_recebimento')
                ->orderByDesc('recebimentos.id'),
            function (Recebimento $recebimento) use ($veCustos) {
                $recebido = $recebimento->quantidade_recebida === null ? null : (float) $recebimento->quantidade_recebida;

                return [
                    'id' => $recebimento->id,
                    'codigo' => $recebimento->codigo,
                    'numero_lote' => $recebimento->numero_lote,
                    'materia_prima' => [
                        'id' => $recebimento->materiaPrima->id,
                        'nome' => $recebimento->materiaPrima->nome,
                        'unidade_medida' => $recebimento->materiaPrima->unidade_medida,
                    ],
                    'fornecedor' => $recebimento->fornecedor
                        ? ['id' => $recebimento->fornecedor->id, 'nome' => $recebimento->fornecedor->nome]
                        : null,
                    'procedencia' => $recebimento->procedencia,
                    'data_recebimento' => $recebimento->data_recebimento?->toDateString(),
                    'data_validade' => $recebimento->data_validade?->toDateString(),
                    'saldo' => $recebido === null
                        ? null
                        : Decimal::quantidade(round($recebido - (float) $recebimento->getAttribute('consumido'), 4)),
                    ...($veCustos ? ['custo_unitario' => $recebimento->custo_unitario] : []),
                ];
            },
            'numero_lote',
            ['recebimentos.data_validade', $filtros['validos_em'] ?? null],
        );
    }

    public function lotes(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Lote::class);
        $filtros = $request->validate([
            'com_saldo' => ['nullable', 'boolean'],
            'validos_em' => ['nullable', 'date'],
            'expedicao_id' => ['nullable', 'integer', EmpresaAtual::existe('expedicoes')],
            'excluir' => ['nullable', 'array', 'max:50'],
            'excluir.*' => ['integer'],
        ]);

        $expedicaoEmEdicao = $filtros['expedicao_id'] ?? null;
        $expedido = ExpedicaoItem::query()
            ->selectRaw('coalesce(sum(quantidade), 0)')
            ->whereColumn('expedicao_itens.lote_id', 'lotes.id')
            ->whereHas('expedicao')
            ->when($expedicaoEmEdicao, fn (Builder $q) => $q->where('expedicao_itens.expedicao_id', '!=', $expedicaoEmEdicao));

        $comSaldo = (bool) ($filtros['com_saldo'] ?? false);

        return $this->responder(
            $request,
            Lote::query()
                ->select('lotes.*')
                ->selectSub($expedido, 'expedido')
                ->with('produto'),
            fn (Builder $q) => $q
                ->when($comSaldo, fn (Builder $s) => $s->where('lotes.quantidade_produzida', '>', $expedido))
                ->when($filtros['excluir'] ?? [], fn (Builder $e, array $ids) => $e->whereNotIn('lotes.id', $ids)),
            ['codigo_lote', 'produto.nome'],
            fn (Builder $q) => $comSaldo
                ? $q->orderByRaw('lotes.data_validade asc nulls last')->orderBy('lotes.data_fabricacao')->orderBy('lotes.id')
                : $q->orderByDesc('lotes.data_fabricacao')->orderByDesc('lotes.codigo_lote'),
            fn (Lote $lote) => [
                'id' => $lote->id,
                'codigo_lote' => $lote->codigo_lote,
                'produto' => ['id' => $lote->produto->id, 'nome' => $lote->produto->nome],
                'unidade_medida' => $lote->unidade_medida,
                'data_fabricacao' => $lote->data_fabricacao?->toDateString(),
                'data_validade' => $lote->data_validade?->toDateString(),
                'saldo' => Decimal::quantidade(round((float) $lote->quantidade_produzida - (float) $lote->getAttribute('expedido'), 4)),
            ],
            'codigo_lote',
            ['lotes.data_validade', $filtros['validos_em'] ?? null],
        );
    }

    /**
     * @param  Builder<Model>  $consulta
     * @param  list<string>  $colunas
     * @param  array{0: string, 1: ?string}|null  $validade
     */
    private function responder(
        Request $request,
        Builder $consulta,
        callable $filtrar,
        array $colunas,
        callable $ordenar,
        callable $formatar,
        ?string $colunaDeInicio = null,
        ?array $validade = null,
    ): JsonResponse {
        $parametros = $request->validate([
            'busca' => ['nullable', 'string', 'max:'.Limites::BUSCA_MAXIMA],
            'limite' => ['nullable', 'integer', 'min:1', 'max:'.self::LIMITE_MAXIMO],
            'id' => ['nullable', 'integer', 'min:1'],
        ]);

        if (isset($parametros['id'])) {
            $registros = $consulta->whereKey($parametros['id'])->get();

            return response()->json(['data' => $registros->map($formatar)->values(), 'total' => $registros->count()]);
        }

        $termo = $this->termoDeBusca($request);
        $filtrar($consulta);
        BuscaSemAcento::aplicar($consulta, $colunas, $termo);

        [$colunaDeValidade, $validosEm] = $validade ?? [null, null];
        $vencidos = null;

        if ($colunaDeValidade !== null && $validosEm !== null) {
            $vencidos = (clone $consulta)->whereDate($colunaDeValidade, '<', $validosEm)->toBase()->getCountForPagination();
            $consulta->where(fn (Builder $q) => $q->whereNull($colunaDeValidade)->orWhereDate($colunaDeValidade, '>=', $validosEm));
        }

        $total = $consulta->toBase()->getCountForPagination();

        BuscaSemAcento::ordenarPeloInicio($consulta, $colunaDeInicio ?? $colunas[0], $termo);
        $ordenar($consulta);

        $registros = $consulta->limit($parametros['limite'] ?? self::LIMITE_PADRAO)->get();

        return response()->json([
            'data' => $registros->map($formatar)->values(),
            'total' => $total,
            ...($vencidos === null ? [] : ['vencidos' => $vencidos]),
        ]);
    }
}
