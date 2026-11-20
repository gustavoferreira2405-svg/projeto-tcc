<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProdutoRequest;
use App\Http\Resources\ProdutoResource;
use App\Models\Empresa;
use App\Models\Produto;
use App\Services\AuditoriaService;
use App\Services\SaidaRecenteService;
use App\Support\EmpresaAtual;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProdutoController extends Controller
{
    public function __construct(
        private readonly AuditoriaService $auditoria,
        private readonly SaidaRecenteService $saidas,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Produto::class);

        $produtos = Produto::query()
            ->busca($this->termoDeBusca($request))
            ->when(
                $request->filled('ativo'),
                fn ($q) => $q->where('ativo', $request->boolean('ativo')),
            )
            ->withCount(['lotes', 'lotes as lotes_no_historico' => fn ($q) => $q->withTrashed()])
            ->orderBy('nome')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        $saidas = $this->saidas->porProduto($produtos->getCollection()->modelKeys());
        $produtos->getCollection()->each(fn (Produto $produto) => $produto->setAttribute(
            'saiu_recente',
            $saidas[$produto->id] ?? ['quantidade' => 0.0, 'expedicoes' => 0],
        ));

        return ProdutoResource::collection($produtos)->additional(['meta' => [
            'destaques' => [
                'em_uso' => Produto::query()->emDestaque()->count(),
                'limite' => (int) config('painel.lugares'),
            ],
            'dias_do_que_saiu' => $this->saidas->dias(),
        ]]);
    }

    public function store(ProdutoRequest $request): JsonResponse
    {
        $produto = $this->salvar($request->validated());
        $this->auditoria->registrarCriacao($produto);

        return ProdutoResource::make($produto->loadCount('lotes'))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Produto $produto): ProdutoResource
    {
        $this->authorize('view', $produto);

        return ProdutoResource::make($produto->loadCount('lotes'));
    }

    public function update(ProdutoRequest $request, Produto $produto): ProdutoResource
    {
        $anteriores = $produto->getOriginal();
        $this->salvar($request->validated(), $produto);
        $this->auditoria->registrarAtualizacao($produto, $anteriores);

        return ProdutoResource::make($produto->loadCount('lotes'));
    }

    /** @param  array<string, mixed>  $dados */
    private function salvar(array $dados, ?Produto $produto = null): Produto
    {
        return DB::transaction(function () use ($dados, $produto) {
            if (! ($dados['ativo'] ?? $produto?->ativo ?? true)) {
                $dados['destaque'] = false;
            }

            if (($dados['destaque'] ?? false) && ! $produto?->destaque) {
                $this->conferirLugarParaDestaque();
            }

            if ($produto === null) {
                return Produto::create($dados);
            }

            $produto->update($dados);

            return $produto;
        });
    }

    private function conferirLugarParaDestaque(): void
    {
        Empresa::query()->whereKey(EmpresaAtual::id())->lockForUpdate()->first();
        $limite = (int) config('painel.lugares');

        if (Produto::query()->emDestaque()->count() >= $limite) {
            throw ValidationException::withMessages([
                'destaque' => "Já há {$limite} produtos em destaque, o máximo que cabe no painel. "
                    .'Tire o destaque de um deles antes de marcar este.',
            ]);
        }
    }

    public function destroy(Produto $produto): JsonResponse
    {
        $this->authorize('delete', $produto);

        $totalLotes = $produto->lotes()->withTrashed()->count();

        if ($totalLotes > 0) {
            throw ValidationException::withMessages([
                'produto' => "Este produto tem {$totalLotes} lote(s) no histórico e não pode ser excluído. "
                    .'Inative-o para tirá-lo da lista de opções sem perder o histórico.',
            ]);
        }

        $this->auditoria->registrarExclusao($produto);
        $produto->delete();

        return response()->json(null, 204);
    }
}
