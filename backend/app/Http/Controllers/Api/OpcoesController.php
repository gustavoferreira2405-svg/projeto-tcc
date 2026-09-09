<?php

namespace App\Http\Controllers\Api;

use App\Enums\PerfilUsuario;
use App\Enums\UnidadeMedida;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class OpcoesController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'unidades_medida' => UnidadeMedida::paraSelecao(),
                'perfis' => array_map(
                    fn (PerfilUsuario $perfil) => ['valor' => $perfil->value, 'rotulo' => $perfil->rotulo()],
                    PerfilUsuario::cases(),
                ),
            ],
        ]);
    }
}
