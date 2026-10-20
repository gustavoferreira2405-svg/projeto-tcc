<?php

namespace App\Policies;

use App\Models\Produto;
use App\Models\User;

class ProdutoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function view(User $usuario, Produto $registro): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function update(User $usuario, Produto $registro): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function delete(User $usuario, Produto $registro): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }
}
