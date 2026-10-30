<?php

namespace App\Policies;

use App\Models\Lote;
use App\Models\User;
use App\Support\JanelaDeCorrecao;
use Illuminate\Auth\Access\Response;

class LotePolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->pode('lotes.consultar');
    }

    public function view(User $usuario, Lote $lote): bool
    {
        return $usuario->pode('lotes.consultar');
    }

    public function create(User $usuario): bool
    {
        return $usuario->pode('lotes.registrar');
    }

    public function update(User $usuario, Lote $lote): Response
    {
        return JanelaDeCorrecao::decidir($usuario, $lote, 'lotes', fn () => array_key_exists('itens_expedidos_count', $lote->getAttributes())
            ? (int) $lote->itens_expedidos_count > 0
            : $lote->itensExpedidos()->exists());
    }

    public function delete(User $usuario, Lote $lote): bool
    {
        return $usuario->pode('lotes.excluir');
    }

    public function imprimirEtiqueta(User $usuario, Lote $lote): bool
    {
        return $usuario->pode('etiquetas.imprimir') && $this->view($usuario, $lote);
    }
}
