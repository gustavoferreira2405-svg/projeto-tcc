<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExpedicaoRequest;
use App\Http\Resources\ExpedicaoResource;
use App\Models\Expedicao;
use App\Services\AuditoriaService;
use App\Services\ExpedicaoService;
use App\Support\EmpresaAtual;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExpedicaoController extends Controller
{
    private const RELACOES = ['cliente', 'usuario', 'itens.lote.produto'];

    public function __construct(
        private readonly ExpedicaoService $expedicoes,
        private readonly AuditoriaService $auditoria,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Expedicao::class);

        $filtros = $request->validate([
            'cliente_id' => ['nullable', 'integer', EmpresaAtual::existe('clientes')],
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date'],
            'codigo_lote' => ['nullable', 'string', 'max:60'],
        ]);

        $expedicoes = Expedicao::query()
            ->when($filtros['cliente_id'] ?? null, fn (Builder $q, $id) => $q->where('cliente_id', $id))
            ->when($filtros['data_inicio'] ?? null, fn (Builder $q, $d) => $q->whereDate('data_expedicao', '>=', $d))
            ->when($filtros['data_fim'] ?? null, fn (Builder $q, $d) => $q->whereDate('data_expedicao', '<=', $d))
            ->when(
                $filtros['codigo_lote'] ?? null,
                fn (Builder $q, $codigo) => $q->whereHas(
                    'itens.lote',
                    fn (Builder $l) => $l->where('codigo_lote', 'ilike', '%'.$codigo.'%'),
                ),
            )
            ->when($this->termoDeBusca($request), fn (Builder $q, $termo) => $q->where(
                fn (Builder $grupo) => $grupo
                    ->where('documento_fiscal', 'ilike', '%'.$termo.'%')
                    ->orWhereHas('cliente', fn (Builder $c) => $c->where('nome', 'ilike', '%'.$termo.'%'))
            ))
            ->with(self::RELACOES)
            ->orderByDesc('data_expedicao')
            ->orderByDesc('id')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return ExpedicaoResource::collection($expedicoes);
    }

    public function store(ExpedicaoRequest $request): JsonResponse
    {
        $expedicao = $this->expedicoes->criar($request->validated(), $request->user());
        $this->auditoria->registrarCriacao($expedicao);

        return ExpedicaoResource::make($expedicao->load(self::RELACOES))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Expedicao $expedicao): ExpedicaoResource
    {
        $this->authorize('view', $expedicao);

        return ExpedicaoResource::make($expedicao->load(self::RELACOES));
    }

    public function update(ExpedicaoRequest $request, Expedicao $expedicao): ExpedicaoResource
    {
        $anteriores = $expedicao->getOriginal();
        $atualizada = $this->expedicoes->atualizar($expedicao, $request->validated());
        $this->auditoria->registrarAtualizacao($atualizada, $anteriores);

        return ExpedicaoResource::make($atualizada->load(self::RELACOES));
    }

    public function destroy(Expedicao $expedicao): JsonResponse
    {
        $this->authorize('delete', $expedicao);

        $this->auditoria->registrarExclusao($expedicao);
        $expedicao->delete();

        return response()->json(null, 204);
    }
}
