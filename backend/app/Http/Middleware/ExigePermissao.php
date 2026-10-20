<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExigePermissao
{
    public function handle(Request $request, Closure $next, string ...$permissoes): Response
    {
        $usuario = $request->user();

        foreach ($permissoes as $permissao) {
            if (! $usuario?->pode($permissao)) {
                throw new AuthorizationException;
            }
        }

        return $next($request);
    }
}
