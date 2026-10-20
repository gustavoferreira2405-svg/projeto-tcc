<?php

namespace App\Policies;

use App\Models\Empresa;
use App\Models\User;

class EmpresaPolicy
{
    public function view(User $usuario, Empresa $empresa): bool
    {
        return $usuario->empresa_id === $empresa->id;
    }

    public function update(User $usuario, Empresa $empresa): bool
    {
        return $usuario->empresa_id === $empresa->id && $usuario->pode('configuracoes.editar');
    }
}
