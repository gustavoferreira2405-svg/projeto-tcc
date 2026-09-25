<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    private const NAO_ENCONTRADO = 'Registro não encontrado. Confira o código informado.';

    public function viewAny(User $usuario): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function view(User $usuario, User $alvo): Response
    {
        if (! $usuario->mesmaEmpresaQue($alvo)) {
            return Response::denyAsNotFound(self::NAO_ENCONTRADO);
        }

        return $usuario->gerenciaUsuarios() ? Response::allow() : Response::deny();
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function update(User $usuario, User $alvo): Response
    {
        if (! $usuario->mesmaEmpresaQue($alvo)) {
            return Response::denyAsNotFound(self::NAO_ENCONTRADO);
        }

        return $usuario->gerenciaUsuarios() ? Response::allow() : Response::deny();
    }

    public function delete(User $usuario, User $alvo): Response
    {
        if (! $usuario->mesmaEmpresaQue($alvo)) {
            return Response::denyAsNotFound(self::NAO_ENCONTRADO);
        }

        return $usuario->gerenciaUsuarios() && $usuario->isNot($alvo)
            ? Response::allow()
            : Response::deny();
    }
}
