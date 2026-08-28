<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — Gestao da producao, rastreabilidade e custos
|--------------------------------------------------------------------------
| Toda a comunicacao com a SPA em Vue passa por aqui. A camada de
| apresentacao nao acessa o banco nem regras de negocio diretamente.
|
| Observacao de arquitetura: o unico verbo de escrita de dados operacionais
| e POST /lotes. Rastreabilidade, custos e indicadores sao exclusivamente
| de leitura, porque derivam do lote.
*/

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    // Etapa 2 — Cadastros:      /produtos, /materias-primas, /fornecedores
    // Etapa 3 — Lotes:          /lotes  (a entrada unica)
    // Etapa 4 — Rastreabilidade:/rastreabilidade/*
    // Etapa 5 — Custos:         /custos/*
    // Etapa 6 — Dashboard:      /indicadores/*, /relatorios/*
});
