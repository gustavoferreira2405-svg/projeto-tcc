<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, Cliente $cliente): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function update(User $usuario, Cliente $cliente): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, Cliente $cliente): bool
    {
        return $usuario->gerenciaCadastros();
    }
}
