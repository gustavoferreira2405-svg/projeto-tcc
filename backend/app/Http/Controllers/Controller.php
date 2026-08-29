<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    // Habilita $this->authorize(...) nos controllers, que delega as Policies.
    use AuthorizesRequests;

    /**
     * Tamanho da pagina pedido pelo cliente, com teto para proteger a API
     * de uma consulta que tentasse trazer o banco inteiro.
     */
    protected function porPagina(Request $request, int $padrao = 15, int $maximo = 100): int
    {
        return min(max((int) $request->query('por_pagina', (string) $padrao), 1), $maximo);
    }
}
