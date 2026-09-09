<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function view(User $usuario, User $alvo): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function update(User $usuario, User $alvo): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function delete(User $usuario, User $alvo): bool
    {
        return $usuario->gerenciaUsuarios() && $usuario->isNot($alvo);
    }
}
