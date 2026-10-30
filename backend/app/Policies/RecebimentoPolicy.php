<?php

namespace App\Policies;

use App\Models\Recebimento;
use App\Models\User;
use App\Support\JanelaDeCorrecao;
use Illuminate\Auth\Access\Response;

class RecebimentoPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('entradas.consultar');
    }

    public function view(User $usuario, Recebimento $recebimento): bool
    {
        return $usuario->pode('entradas.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('entradas.registrar');
    }

    public function update(User $usuario, Recebimento $recebimento): Response
    {
        return JanelaDeCorrecao::decidir($usuario, $recebimento, 'entradas', fn () => array_key_exists('consumos_count', $recebimento->getAttributes())
            ? (int) $recebimento->consumos_count > 0
            : $recebimento->consumos()->exists());
    }

    public function delete(User $usuario, Recebimento $recebimento): bool
    {
        return $usuario->pode('entradas.excluir');
    }

    public function imprimirEtiqueta(User $usuario, Recebimento $recebimento): bool
    {
        return $usuario->pode('etiquetas.imprimir') && $this->view($usuario, $recebimento);
    }
}
