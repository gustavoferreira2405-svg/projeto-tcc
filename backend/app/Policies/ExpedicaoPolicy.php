<?php

namespace App\Policies;

use App\Models\Expedicao;
use App\Models\User;
use App\Support\JanelaDeCorrecao;
use Illuminate\Auth\Access\Response;

class ExpedicaoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('saidas.consultar');
    }

    public function view(User $usuario, Expedicao $expedicao): bool
    {
        return $usuario->pode('saidas.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('saidas.registrar');
    }

    public function update(User $usuario, Expedicao $expedicao): Response
    {
        return JanelaDeCorrecao::decidir($usuario, $expedicao, 'saidas', fn () => false);
    }

    public function delete(User $usuario, Expedicao $expedicao): bool
    {
        return $usuario->pode('saidas.excluir');
    }
}
