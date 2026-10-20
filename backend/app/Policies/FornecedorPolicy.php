<?php

namespace App\Policies;

use App\Models\Fornecedor;
use App\Models\User;

class FornecedorPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function view(User $usuario, Fornecedor $registro): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function update(User $usuario, Fornecedor $registro): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function delete(User $usuario, Fornecedor $registro): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }
}
