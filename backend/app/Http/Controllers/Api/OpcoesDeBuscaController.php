<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Support\BuscaSemAcento;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use App\Support\OpcoesDeLote;
use App\Support\OpcoesDeRecebimento;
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

        $opcoes = new OpcoesDeRecebimento($request->user(), $filtros['lote_id'] ?? null);

        return $this->responder(
            $request,
            $opcoes->consulta(),
            fn (Builder $q) => $q
                ->when($filtros['materia_prima_id'] ?? null, fn (Builder $m, $id) => $m->where('recebimentos.materia_prima_id', $id))
                ->when($filtros['com_saldo'] ?? false, fn (Builder $s) => $opcoes->comSaldo($s)),
            ['codigo', 'numero_lote', 'procedencia', 'documento_fiscal', 'materiaPrima.nome', 'fornecedor.nome'],
            fn (Builder $q) => $q
                ->orderByRaw('recebimentos.data_validade asc nulls last')
                ->orderByDesc('recebimentos.data_recebimento')
                ->orderByDesc('recebimentos.id'),
            $opcoes->item(...),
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

        $opcoes = new OpcoesDeLote($filtros['expedicao_id'] ?? null);
        $comSaldo = (bool) ($filtros['com_saldo'] ?? false);

        return $this->responder(
            $request,
            $opcoes->consulta(),
            fn (Builder $q) => $q
                ->when($comSaldo, fn (Builder $s) => $opcoes->comSaldo($s))
                ->when($filtros['excluir'] ?? [], fn (Builder $e, array $ids) => $e->whereNotIn('lotes.id', $ids)),
            ['codigo_lote', 'produto.nome'],
            fn (Builder $q) => $comSaldo
                ? $q->orderByRaw('lotes.data_validade asc nulls last')->orderBy('lotes.data_fabricacao')->orderBy('lotes.id')
                : $q->orderByDesc('lotes.data_fabricacao')->orderByDesc('lotes.codigo_lote'),
            $opcoes->item(...),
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
