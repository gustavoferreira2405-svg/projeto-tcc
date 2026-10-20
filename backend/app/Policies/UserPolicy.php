<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserPolicy
{
    private const NAO_ENCONTRADO = 'Registro não encontrado. Confira o código informado.';

    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('usuarios.gerenciar');
    }

    public function view(User $usuario, User $alvo): Response
    {
        return $this->naMesmaEmpresa($usuario, $alvo, $usuario->pode('usuarios.gerenciar'));
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('usuarios.gerenciar');
    }

    public function update(User $usuario, User $alvo): Response
    {
        return $this->naMesmaEmpresa($usuario, $alvo, $usuario->pode('usuarios.gerenciar'));
    }

    public function delete(User $usuario, User $alvo): Response
    {
        return $this->naMesmaEmpresa($usuario, $alvo, $usuario->pode('usuarios.gerenciar') && $usuario->isNot($alvo));
    }

    private function naMesmaEmpresa(User $usuario, User $alvo, bool $permitido): Response
    {
        if (! $usuario->mesmaEmpresaQue($alvo)) {
            return Response::denyAsNotFound(self::NAO_ENCONTRADO);
        }

        return $permitido ? Response::allow() : Response::deny();
    }
}
