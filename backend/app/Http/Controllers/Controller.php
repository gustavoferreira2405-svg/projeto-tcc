<?php

namespace App\Http\Controllers;

use App\Support\Limites;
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

    /**
     * Termo de busca, truncado.
     *
     * Um ILIKE '%...%' com dezenas de milhares de caracteres varre a tabela
     * inteira comparando um padrao que nunca vai casar — custo alto, resultado
     * garantidamente vazio. Cortar no limite devolve a mesma resposta sem o
     * custo. Vazio vira null para que os scopes ignorem o filtro.
     */
    protected function termoDeBusca(Request $request, string $chave = 'busca'): ?string
    {
        $termo = trim((string) $request->query($chave, ''));

        return $termo === '' ? null : mb_substr($termo, 0, Limites::BUSCA_MAXIMA);
    }
}
