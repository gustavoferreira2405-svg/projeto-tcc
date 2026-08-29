<?php

namespace App\Policies;

use App\Models\MateriaPrima;
use App\Models\User;

/**
 * Cadastros sao de leitura livre para qualquer usuario autenticado — o
 * operador precisa consulta-los para registrar um lote — mas so admin e
 * gestor podem alterar.
 */
class MateriaPrimaPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, MateriaPrima $registro): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function update(User $usuario, MateriaPrima $registro): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, MateriaPrima $registro): bool
    {
        return $usuario->gerenciaCadastros();
    }
}
