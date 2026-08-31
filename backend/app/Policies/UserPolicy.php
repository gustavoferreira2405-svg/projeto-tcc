<?php

namespace App\Policies;

use App\Models\User;

/**
 * Gestao de usuarios e exclusiva do administrador.
 *
 * As regras de auto-protecao (nao se inativar, nao derrubar o ultimo admin)
 * ficam no UsuarioRequest e no controller, porque dependem do conteudo do
 * formulario e do estado do banco, nao apenas de quem esta pedindo.
 */
class UserPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function view(User $usuario, User $alvo): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function create(User $usuario): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function update(User $usuario, User $alvo): bool
    {
        return $usuario->gerenciaUsuarios();
    }

    public function delete(User $usuario, User $alvo): bool
    {
        // Inativar a si mesmo tiraria o proprio acesso na hora seguinte.
        return $usuario->gerenciaUsuarios() && $usuario->isNot($alvo);
    }
}
