<?php

namespace App\Policies;

use App\Models\Recebimento;
use App\Models\User;

/**
 * Mesma logica do lote de producao: o recebimento e um evento operacional, e
 * quem esta na doca recebendo a carga precisa poder registrar na hora. Corrigir
 * um recebimento ja gravado altera saldo e custo, entao fica com a gestao.
 */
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
