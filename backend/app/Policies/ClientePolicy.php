<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

class ClientePolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function view(User $usuario, Cliente $cliente): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function update(User $usuario, Cliente $cliente): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function delete(User $usuario, Cliente $cliente): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }
}
