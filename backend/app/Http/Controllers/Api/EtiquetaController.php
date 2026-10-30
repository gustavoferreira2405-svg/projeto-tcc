<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImprimirEtiquetasRequest;
use App\Http\Requests\LerEtiquetaRequest;
use App\Models\Lote;
use App\Models\Recebimento;
use App\Services\EtiquetaService;
use App\Support\ConteudoDaEtiqueta;
use App\Support\EmpresaAtual;
use App\Support\Formato;
use App\Support\OpcoesDeLote;
use App\Support\OpcoesDeRecebimento;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class EtiquetaController extends Controller
{
    private const PERMISSAO_DA_TELA = [
        LerEtiquetaRequest::USO_LOTE => 'lotes.registrar',
        LerEtiquetaRequest::USO_EXPEDICAO => 'saidas.registrar',
        LerEtiquetaRequest::USO_RASTREABILIDADE => 'rastreabilidade.consultar',
    ];

    public function folha(EtiquetaService $etiquetas): JsonResponse
    {
        Gate::authorize('imprimir-etiquetas');

        return response()->json(['data' => [
            'colunas' => (int) config('etiquetas.folha.colunas'),
            'linhas' => (int) config('etiquetas.folha.linhas'),
            'etiquetas_por_folha' => $etiquetas->etiquetasPorFolha(),
            'etiquetas_maximas' => ImprimirEtiquetasRequest::ETIQUETAS_MAXIMAS,
            'etiqueta' => [
                'largura_mm' => (float) config('etiquetas.folha.etiqueta_largura_mm'),
                'altura_mm' => (float) config('etiquetas.folha.etiqueta_altura_mm'),
            ],
        ]]);
    }

    public function recebimentos(ImprimirEtiquetasRequest $request, EtiquetaService $etiquetas): Response
    {
        Gate::authorize('imprimir-etiquetas');

        $itens = $request->itens();
        $recebimentos = Recebimento::with(['materiaPrima', 'fornecedor'])
            ->findOrFail(array_column($itens, 'id'))
            ->keyBy('id');

        $recebimentos->each(fn (Recebimento $recebimento) => $this->authorize('imprimirEtiqueta', $recebimento));

        $pdf = $etiquetas->pdf(
            $etiquetas->distribuir(
                array_map(fn (array $item) => [
                    'etiqueta' => $etiquetas->doRecebimento($recebimentos[$item['id']]),
                    'copias' => $item['copias'],
                ], $itens),
                $request->inicio(),
            ),
            'Etiquetas de recebimento',
            $request->user()->empresa?->nomeDeExibicao() ?? '',
        );

        $nome = count($itens) === 1
            ? 'etiquetas-'.$recebimentos[$itens[0]['id']]->codigo
            : 'etiquetas-de-'.count($itens).'-recebimentos';

        return $this->arquivoPdf($pdf, $nome);
    }

    public function lotes(ImprimirEtiquetasRequest $request, EtiquetaService $etiquetas): Response
    {
        Gate::authorize('imprimir-etiquetas');

        $itens = $request->itens();
        $lotes = Lote::with('produto')
            ->findOrFail(array_column($itens, 'id'))
            ->keyBy('id');

        $lotes->each(fn (Lote $lote) => $this->authorize('imprimirEtiqueta', $lote));

        $pdf = $etiquetas->pdf(
            $etiquetas->distribuir(
                array_map(fn (array $item) => [
                    'etiqueta' => $etiquetas->doLote($lotes[$item['id']]),
                    'copias' => $item['copias'],
                ], $itens),
                $request->inicio(),
            ),
            'Etiquetas de lote',
            $request->user()->empresa?->nomeDeExibicao() ?? '',
        );

        $nome = count($itens) === 1
            ? 'etiquetas-'.$lotes[$itens[0]['id']]->codigo_lote
            : 'etiquetas-de-'.count($itens).'-lotes';

        return $this->arquivoPdf($pdf, $nome);
    }

    public function leitura(LerEtiquetaRequest $request): JsonResponse
    {
        Gate::authorize('ler-etiquetas');

        $uso = $request->validated('uso');

        if (! $request->user()->pode(self::PERMISSAO_DA_TELA[$uso])) {
            throw new AuthorizationException;
        }

        $etiqueta = ConteudoDaEtiqueta::interpretar($request->validated('conteudo'));

        if ($etiqueta === null) {
            return $this->recusar(422, 'nao_e_etiqueta', 'Este QR Code não é uma etiqueta do sistema.');
        }

        if ($etiqueta['empresa_id'] !== null && $etiqueta['empresa_id'] !== (int) EmpresaAtual::id()) {
            return $this->naoEncontrada();
        }

        return $etiqueta['tipo'] === ConteudoDaEtiqueta::RECEBIMENTO
            ? $this->lerRecebimento($request, $etiqueta['codigo'], $uso)
            : $this->lerLote($request, $etiqueta['codigo'], $uso);
    }

    private function lerRecebimento(LerEtiquetaRequest $request, string $codigo, string $uso): JsonResponse
    {
        $loteEmEdicao = $uso === LerEtiquetaRequest::USO_LOTE ? $request->validated('lote_id') : null;
        $opcoes = new OpcoesDeRecebimento($request->user(), $loteEmEdicao);
        $recebimento = $opcoes->consulta()->where('recebimentos.codigo', $codigo)->first();

        if ($recebimento === null) {
            return $this->naoEncontrada();
        }

        $this->authorize('view', $recebimento);

        if ($uso === LerEtiquetaRequest::USO_EXPEDICAO) {
            return $this->recusar(
                422,
                'tipo_errado',
                'Esta é a etiqueta de um recebimento de matéria-prima. Aqui, leia a etiqueta do lote de produção.',
            );
        }

        if ($uso === LerEtiquetaRequest::USO_LOTE) {
            if ($recebimento->quantidade_recebida === null) {
                return $this->recusar(
                    422,
                    'sem_saldo',
                    "O recebimento {$codigo} está sem a quantidade recebida. Informe a quantidade no recebimento para usá-lo no lote.",
                );
            }

            if (! $opcoes->comSaldo($opcoes->consulta()->whereKey($recebimento->id))->exists()) {
                return $this->recusar(422, 'sem_saldo', "O recebimento {$codigo} está sem saldo.");
            }

            if ($this->vencido($recebimento->data_validade, $request->validated('data'))) {
                return $this->recusar(
                    422,
                    'vencido',
                    "O recebimento {$codigo} venceu em ".Formato::data($recebimento->data_validade).', antes da data de fabricação.',
                );
            }
        }

        return response()->json(['tipo' => ConteudoDaEtiqueta::RECEBIMENTO, 'registro' => $opcoes->item($recebimento)]);
    }

    private function lerLote(LerEtiquetaRequest $request, string $codigo, string $uso): JsonResponse
    {
        $expedicaoEmEdicao = $uso === LerEtiquetaRequest::USO_EXPEDICAO ? $request->validated('expedicao_id') : null;
        $opcoes = new OpcoesDeLote($expedicaoEmEdicao);
        $lote = $opcoes->consulta()->where('lotes.codigo_lote', $codigo)->first();

        if ($lote === null) {
            return $this->naoEncontrada();
        }

        $this->authorize('view', $lote);

        if ($uso === LerEtiquetaRequest::USO_LOTE) {
            return $this->recusar(
                422,
                'tipo_errado',
                'Esta é a etiqueta de um lote de produção. Aqui, leia a etiqueta do recebimento da matéria-prima.',
            );
        }

        if ($uso === LerEtiquetaRequest::USO_EXPEDICAO) {
            if (! $opcoes->comSaldo($opcoes->consulta()->whereKey($lote->id))->exists()) {
                return $this->recusar(422, 'sem_saldo', "O lote {$codigo} está sem saldo.");
            }

            if ($this->vencido($lote->data_validade, $request->validated('data'))) {
                return $this->recusar(
                    422,
                    'vencido',
                    "O lote {$codigo} venceu em ".Formato::data($lote->data_validade).', antes da data da expedição.',
                );
            }
        }

        return response()->json(['tipo' => ConteudoDaEtiqueta::LOTE, 'registro' => $opcoes->item($lote)]);
    }

    private function vencido(?CarbonInterface $validade, ?string $data): bool
    {
        return $validade !== null && $data !== null && $validade->lt(Carbon::parse($data)->startOfDay());
    }

    private function naoEncontrada(): JsonResponse
    {
        return $this->recusar(404, 'nao_encontrada', 'Etiqueta não encontrada nesta empresa.');
    }

    private function recusar(int $situacao, string $motivo, string $mensagem): JsonResponse
    {
        return response()->json(['message' => $mensagem, 'motivo' => $motivo], $situacao);
    }

    private function arquivoPdf(string $pdf, string $nome): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.preg_replace('/[^A-Za-z0-9-]/', '', $nome).'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
