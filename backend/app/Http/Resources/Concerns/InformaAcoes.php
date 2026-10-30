<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Http\Request;

trait InformaAcoes
{
    /** @return array{ver: bool, editar: bool, excluir: bool, etiqueta?: bool} */
    protected function acoesPermitidas(Request $request, bool $podeSerExcluido = true, bool $temEtiqueta = false): array
    {
        $usuario = $request->user();

        return [
            'ver' => (bool) $usuario?->can('view', $this->resource),
            'editar' => (bool) $usuario?->can('update', $this->resource),
            'excluir' => $podeSerExcluido && (bool) $usuario?->can('delete', $this->resource),
            ...($temEtiqueta ? ['etiqueta' => (bool) $usuario?->can('imprimirEtiqueta', $this->resource)] : []),
        ];
    }

    protected function contagem(string $atributo, callable $contar): int
    {
        return array_key_exists($atributo, $this->resource->getAttributes())
            ? (int) $this->resource->getAttribute($atributo)
            : (int) $contar();
    }
}
