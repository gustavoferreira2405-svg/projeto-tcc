<?php

namespace App\Policies;

use App\Models\Expedicao;
use App\Models\User;

class ExpedicaoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, Expedicao $expedicao): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return true;
    }

    public function update(User $usuario, Expedicao $expedicao): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, Expedicao $expedicao): bool
    {
        return $usuario->ehAdmin();
    }
}
