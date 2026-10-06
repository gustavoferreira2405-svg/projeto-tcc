<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportacaoNfeRequest;
use App\Http\Requests\LeituraNfeRequest;
use App\Http\Resources\RecebimentoResource;
use App\Services\ImportacaoNfeService;
use Illuminate\Http\JsonResponse;

class ImportacaoNfeController extends Controller
{
    public function __construct(private readonly ImportacaoNfeService $importacao) {}

    public function leitura(LeituraNfeRequest $request): JsonResponse
    {
        $previa = $this->importacao->previa(
            $request->file('arquivo')->get(),
            $request->user()->empresa,
        );

        return response()->json(['data' => $previa]);
    }

    public function store(ImportacaoNfeRequest $request): JsonResponse
    {
        $recebimentos = $this->importacao->importar($request->validated(), $request->user());

        return response()->json([
            'data' => RecebimentoResource::collection($recebimentos->each->load(['materiaPrima', 'fornecedor'])),
            'mensagem' => $recebimentos->count() === 1
                ? '1 recebimento registrado a partir da nota.'
                : "{$recebimentos->count()} recebimentos registrados a partir da nota.",
        ], 201);
    }
}
