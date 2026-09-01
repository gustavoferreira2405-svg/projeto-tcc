<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoteRequest;
use App\Http\Resources\LoteResource;
use App\Models\Lote;
use App\Models\Produto;
use App\Services\AuditoriaService;
use App\Services\CodigoLoteService;
use App\Services\LoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

/**
 * O segundo dos dois registros operacionais do sistema — o primeiro e o
 * recebimento de materia-prima.
 *
 * Rastreabilidade, estoque, custos e indicadores nao tem controller de escrita
 * porque derivam do que e gravado aqui e no recebimento.
 */
class LoteController extends Controller
{
    /** Relacoes necessarias para derivar custos e indicadores. */
    private const RELACOES = [
        'produto',
        'usuario',
        'materiasPrimas.materiaPrima',
        'materiasPrimas.recebimento.fornecedor',
        'custos',
    ];

    public function __construct(
        private readonly LoteService $lotes,
        private readonly CodigoLoteService $codigos,
        private readonly AuditoriaService $auditoria,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Lote::class);

        $lotes = Lote::query()
            ->periodo($request->query('data_inicio'), $request->query('data_fim'))
            ->doProduto($request->query('produto_id'))
            ->when(
                $request->filled('codigo_lote'),
                fn ($q) => $q->where('codigo_lote', 'ilike', '%'.$request->query('codigo_lote').'%'),
            )
            // Eager loading e o que evita N+1 ao derivar custo e rendimento
            // de cada lote da pagina.
            ->with(self::RELACOES)
            ->orderByDesc('data_fabricacao')
            ->orderByDesc('id')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return LoteResource::collection($lotes);
    }

    public function store(LoteRequest $request): JsonResponse
    {
        // Autorizacao (create) aplicada pelo FormRequest, antes da validacao.
        $lote = $this->lotes->criar($request->validated(), $request->user());
        $this->auditoria->registrarCriacao($lote);

        return LoteResource::make($lote->load(self::RELACOES))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Lote $lote): LoteResource
    {
        $this->authorize('view', $lote);

        return LoteResource::make($lote->load(self::RELACOES));
    }

    public function update(LoteRequest $request, Lote $lote): LoteResource
    {
        // Autorizacao (update) aplicada pelo FormRequest, antes da validacao.
        $anteriores = $lote->getOriginal();
        $atualizado = $this->lotes->atualizar($lote, $request->validated());
        $this->auditoria->registrarAtualizacao($atualizado, $anteriores);

        return LoteResource::make($atualizado->load(self::RELACOES));
    }

    /**
     * Soft delete: o lote sai das consultas mas permanece no banco. Apagar de
     * verdade romperia a rastreabilidade de um produto que ja pode ter saido
     * da fabrica.
     */
    public function destroy(Lote $lote): JsonResponse
    {
        $this->authorize('delete', $lote);

        $this->auditoria->registrarExclusao($lote);
        $lote->delete();

        return response()->json(null, 204);
    }

    /**
     * Sugere o proximo codigo livre para exibir no formulario, antes de salvar.
     * E apenas uma previa: o codigo definitivo e gerado dentro da transacao.
     */
    public function proximoCodigo(Request $request): JsonResponse
    {
        $this->authorize('create', Lote::class);

        $dados = $request->validate([
            'produto_id' => ['required', 'integer', 'exists:produtos,id'],
            'data_fabricacao' => ['required', 'date'],
        ]);

        $produto = Produto::findOrFail($dados['produto_id']);

        return response()->json([
            'data' => [
                'codigo_lote' => $this->codigos->gerar($produto, Carbon::parse($dados['data_fabricacao'])),
                'previa' => true,
            ],
        ]);
    }
}
