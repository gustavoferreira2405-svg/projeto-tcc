<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FornecedorController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\MateriaPrimaController;
use App\Http\Controllers\Api\OpcoesController;
use App\Http\Controllers\Api\ProdutoController;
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
    Route::get('opcoes', OpcoesController::class);

    // ---------------------------------------------------------- Cadastros
    // Leitura liberada a qualquer perfil (o operador precisa consultar para
    // registrar o lote); escrita restrita a admin e gestor pelas Policies.
    Route::apiResource('produtos', ProdutoController::class);

    Route::apiResource('materias-primas', MateriaPrimaController::class)
        ->parameters(['materias-primas' => 'materiaPrima']);

    Route::apiResource('fornecedores', FornecedorController::class)
        ->parameters(['fornecedores' => 'fornecedor']);

    // ------------------------------------ Modulo 1: Lotes (ENTRADA UNICA)
    // O unico grupo de rotas com verbos de escrita de dados operacionais.
    Route::get('lotes/proximo-codigo', [LoteController::class, 'proximoCodigo']);
    Route::apiResource('lotes', LoteController::class);

    // Etapa 4 — Rastreabilidade: /rastreabilidade/*
    // Etapa 5 — Custos:          /custos/*
    // Etapa 6 — Dashboard:       /indicadores/*, /relatorios/*
});
