<?php

namespace App\Http\Controllers\Api;

use App\Enums\PerfilUsuario;
use App\Enums\TipoCusto;
use App\Enums\UnidadeMedida;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Listas controladas do dominio, para os selects da interface.
 *
 * Manter isso na API garante que front e back nunca discordem sobre quais
 * valores sao aceitos — as opcoes vem dos mesmos enums usados na validacao.
 */
class OpcoesController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'unidades_medida' => UnidadeMedida::paraSelecao(),
                'tipos_custo' => array_map(
                    fn (TipoCusto $tipo) => ['valor' => $tipo->value, 'rotulo' => $tipo->rotulo()],
                    TipoCusto::cases(),
                ),
                'perfis' => array_map(
                    fn (PerfilUsuario $perfil) => ['valor' => $perfil->value, 'rotulo' => $perfil->rotulo()],
                    PerfilUsuario::cases(),
                ),
            ],
        ]);
    }
}
