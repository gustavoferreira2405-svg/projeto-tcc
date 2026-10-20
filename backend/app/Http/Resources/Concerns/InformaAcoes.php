<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Http\Request;

trait InformaAcoes
{
    /** @return array{corrigir: bool, excluir: bool} */
    protected function acoesPermitidas(Request $request): array
    {
        $usuario = $request->user();

        return [
            'corrigir' => (bool) $usuario?->can('update', $this->resource),
            'excluir' => (bool) $usuario?->can('delete', $this->resource),
        ];
    }
}
