<?php

namespace App\Policies;

use App\Models\Recebimento;
use App\Models\User;

class RecebimentoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, Recebimento $recebimento): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return true;
    }

    public function update(User $usuario, Recebimento $recebimento): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, Recebimento $recebimento): bool
    {
        return $usuario->gerenciaCadastros();
    }
}
