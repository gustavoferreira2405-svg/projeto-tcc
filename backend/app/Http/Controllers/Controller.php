<?php

namespace App\Http\Controllers;

use App\Support\Limites;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    protected function porPagina(Request $request, int $padrao = 25, int $maximo = 100): int
    {
        return min(max((int) $request->query('por_pagina', (string) $padrao), 1), $maximo);
    }

    protected function termoDeBusca(Request $request, string $chave = 'busca'): ?string
    {
        $termo = trim((string) $request->query($chave, ''));

        return $termo === '' ? null : mb_substr($termo, 0, Limites::BUSCA_MAXIMA);
    }
}
