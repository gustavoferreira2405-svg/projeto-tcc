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

    /**
     * Qualquer perfil registra lote — inclusive o operador, que e justamente
     * quem esta no chao de fabrica no momento da producao. Restringir isso
     * empurraria o registro para depois, de memoria ou do caderno, que e
     * exatamente o problema que o sistema resolve.
     */
    public function create(User $usuario): bool
    {
        return true;
    }

    /**
     * Corrigir um lote ja registrado altera custos e indicadores de todo o
     * periodo, entao fica com quem responde pela gestao.
     */
    public function update(User $usuario, Lote $lote): bool
    {
        return $usuario->gerenciaCadastros();
    }

    /** Excluir (soft delete) tira o lote das consultas: so o administrador. */
    public function delete(User $usuario, Lote $lote): bool
    {
        return $usuario->ehAdmin();
    }
}
