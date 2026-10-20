<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportacaoNfeRequest;
use App\Http\Requests\LeituraNfeRequest;
use App\Http\Resources\RecebimentoResource;
use App\Services\ImportacaoNfeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class ImportacaoNfeController extends Controller
{
    public function __construct(private readonly ImportacaoNfeService $importacao) {}

    public function leitura(LeituraNfeRequest $request): JsonResponse
    {
        $usuario = $request->user();
        $previa = $this->importacao->previa($request->file('arquivo')->get(), $usuario->empresa);
        $previa['leitura'] = $this->importacao->guardarLeitura($previa['itens'], $usuario);

        if ($usuario->cannot('ver-custos')) {
            $previa['itens'] = array_map(
                fn (array $item) => Arr::except($item, ['valor_unitario', 'valor_total']),
                $previa['itens'],
            );
        }

        return response()->json(['data' => $previa]);
    }

    public function store(ImportacaoNfeRequest $request): JsonResponse
    {
        $recebimentos = $this->importacao->importar($request->dadosParaGravar(), $request->user());

        return response()->json([
            'data' => RecebimentoResource::collection($recebimentos->each->load(['materiaPrima', 'fornecedor'])),
            'mensagem' => $recebimentos->count() === 1
                ? '1 recebimento registrado a partir da nota.'
                : "{$recebimentos->count()} recebimentos registrados a partir da nota.",
        ], 201);
    }
}
