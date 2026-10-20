<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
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
                'niveis' => array_map(
                    fn (Role $nivel) => ['valor' => $nivel->value, 'rotulo' => $nivel->rotulo()],
                    Role::cases(),
                ),
            ],
        ]);
    }
}
