<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;

class ConferenciaPendente extends Exception implements ShouldntReport
{
    /** @param  list<array{codigo: string, campo: string, mensagem: string}>  $avisos */
    public function __construct(public readonly array $avisos)
    {
        parent::__construct('Confira os valores antes de salvar.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'motivo' => 'conferir_valores',
            'avisos' => $this->avisos,
        ], 422);
    }
}
