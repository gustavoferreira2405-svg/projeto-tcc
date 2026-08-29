<?php

namespace App\Policies;

use App\Models\Fornecedor;
use App\Models\User;

/**
 * Cadastros sao de leitura livre para qualquer usuario autenticado — o
 * operador precisa consulta-los para registrar um lote — mas so admin e
 * gestor podem alterar.
 */
class FornecedorPolicy
{
    public function viewAny(User $usuario): bool
    {
        return true;
    }

    public function view(User $usuario, Fornecedor $registro): bool
    {
        return true;
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function update(User $usuario, Fornecedor $registro): bool
    {
        return $usuario->gerenciaCadastros();
    }

    public function delete(User $usuario, Fornecedor $registro): bool
    {
        return $usuario->gerenciaCadastros();
    }
}
