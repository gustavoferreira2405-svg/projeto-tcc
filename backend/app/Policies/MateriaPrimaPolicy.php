<?php

namespace App\Policies;

use App\Models\MateriaPrima;
use App\Models\User;

class MateriaPrimaPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function view(User $usuario, MateriaPrima $registro): bool
    {
        return $usuario->pode('cadastros.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function update(User $usuario, MateriaPrima $registro): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }

    public function delete(User $usuario, MateriaPrima $registro): bool
    {
        return $usuario->pode('cadastros.gerenciar');
    }
}
