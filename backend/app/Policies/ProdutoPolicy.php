<?php

namespace App\Policies;

use App\Models\Produto;
use App\Models\User;

class ProdutoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, Produto $registro): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function update(User $usuario, Produto $registro): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, Produto $registro): bool
    {
        return $usuario->gerenciaCadastros();
    }
}
