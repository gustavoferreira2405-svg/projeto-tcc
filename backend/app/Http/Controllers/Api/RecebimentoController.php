<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecebimentoRequest;
use App\Http\Resources\RecebimentoResource;
use App\Models\Recebimento;
use App\Services\AuditoriaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * O segundo registro operacional do sistema.
 *
 * Junto com POST /lotes, formam os dois unicos pontos de entrada de dados
 * operacionais. Estoque, rastreabilidade, custos e indicadores derivam deles.
 */
class RecebimentoController extends Controller
{
    private const RELACOES = ['materiaPrima', 'fornecedor', 'usuario'];

    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Recebimento::class);

        $recebimentos = Recebimento::query()
            ->busca($this->termoDeBusca($request))
            ->when(
                $request->filled('materia_prima_id'),
                fn ($q) => $q->where('materia_prima_id', $request->query('materia_prima_id')),
            )
            ->when(
                $request->filled('fornecedor_id'),
                fn ($q) => $q->where('fornecedor_id', $request->query('fornecedor_id')),
            )
            ->when($request->boolean('com_saldo'), fn ($q) => $q->comSaldo())
            ->with(self::RELACOES)
            ->withSum('consumos as total_consumido', 'quantidade_utilizada')
            ->withCount('consumos')
            ->orderByDesc('data_recebimento')
            ->orderByDesc('id')
            ->paginate($this->porPagina($request))
            ->withQueryString();

        return RecebimentoResource::collection($recebimentos);
    }

    public function store(RecebimentoRequest $request): JsonResponse
    {
        // Autorizacao (create) aplicada pelo FormRequest, antes da validacao.
        $recebimento = Recebimento::create([
            ...$request->validated(),
            // Vem do token, nunca do payload.
            'user_id' => $request->user()->id,
        ]);

        $this->auditoria->registrarCriacao($recebimento);

        return RecebimentoResource::make($this->carregar($recebimento))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Recebimento $recebimento): RecebimentoResource
    {
        $this->authorize('view', $recebimento);

        return RecebimentoResource::make($this->carregar($recebimento));
    }

    public function update(RecebimentoRequest $request, Recebimento $recebimento): RecebimentoResource
    {
        // Autorizacao (update) aplicada pelo FormRequest, antes da validacao.
        $anteriores = $recebimento->getOriginal();
        $recebimento->update($request->validated());
        $this->auditoria->registrarAtualizacao($recebimento, $anteriores);

        return RecebimentoResource::make($this->carregar($recebimento));
    }

    /**
     * Recebimento ja consumido nao pode ser excluido: os lotes de producao
     * apontam para ele, e apaga-lo romperia a rastreabilidade da origem.
     */
    public function destroy(Recebimento $recebimento): JsonResponse
    {
        $this->authorize('delete', $recebimento);

        $consumos = $recebimento->consumos()->count();

        if ($consumos > 0) {
            throw ValidationException::withMessages([
                'recebimento' => "Este lote já foi usado em {$consumos} lote(s) de produção e não pode ser "
                    .'excluído, pois é a origem registrada dessa matéria-prima.',
            ]);
        }

        $this->auditoria->registrarExclusao($recebimento);
        $recebimento->delete();

        return response()->json(null, 204);
    }

    private function carregar(Recebimento $recebimento): Recebimento
    {
        return $recebimento->load(self::RELACOES)
            ->loadSum('consumos as total_consumido', 'quantidade_utilizada')
            ->loadCount('consumos');
    }
}
