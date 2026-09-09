<?php

namespace App\Policies;

use App\Models\Lote;
use App\Models\User;

class LotePolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, Lote $lote): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return true;
    }

    public function update(User $usuario, Lote $lote): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, Lote $lote): bool
    {
        return $usuario->ehAdmin();
    }
}
