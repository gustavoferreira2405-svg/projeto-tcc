<?php

use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CustoController;
use App\Http\Controllers\Api\EstoqueController;
use App\Http\Controllers\Api\FornecedorController;
use App\Http\Controllers\Api\IndicadorController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\MateriaPrimaController;
use App\Http\Controllers\Api\OpcoesController;
use App\Http\Controllers\Api\ProdutoController;
use App\Http\Controllers\Api\RastreabilidadeController;
use App\Http\Controllers\Api\RecebimentoController;
use App\Http\Controllers\Api\RelatorioController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API REST — Gestao da producao, rastreabilidade e custos
|--------------------------------------------------------------------------
| Toda a comunicacao com a SPA em Vue passa por aqui. A camada de
| apresentacao nao acessa o banco nem regras de negocio diretamente.
|
| Observacao de arquitetura: existem apenas DOIS registros operacionais —
| POST /recebimentos (o que entra) e POST /lotes (o que e produzido).
| Rastreabilidade, estoque, custos e indicadores sao exclusivamente de
| leitura, porque derivam desses dois.
|
| O recebimento nao pode ser derivado da producao: comprar materia-prima e
| um evento anterior e externo a ela. Sem ele, o saldo de estoque nao teria
| primeiro termo.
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

    // ------------------------------------------ Administracao (so admin)
    Route::apiResource('usuarios', UsuarioController::class)
        ->parameters(['usuarios' => 'usuario']);
    Route::get('auditoria', [AuditoriaController::class, 'index']);

    // ---------------------------------------------------------- Cadastros
    // Leitura liberada a qualquer perfil (o operador precisa consultar para
    // registrar o lote); escrita restrita a admin e gestor pelas Policies.
    Route::apiResource('produtos', ProdutoController::class);

    Route::apiResource('materias-primas', MateriaPrimaController::class)
        ->parameters(['materias-primas' => 'materiaPrima']);

    Route::apiResource('fornecedores', FornecedorController::class)
        ->parameters(['fornecedores' => 'fornecedor']);

    // ------------------------- Recebimento: o 1o registro operacional
    // Comprar materia-prima e um evento anterior e externo a producao,
    // entao nao pode ser derivado dela. Sem este registro o estoque nao
    // tem primeiro termo.
    Route::apiResource('recebimentos', RecebimentoController::class);

    // --------------------------- Estoque de materia-prima (derivado)
    // saldo = recebido - consumido. Sem tabela de movimentacao.
    Route::prefix('estoque')->group(function () {
        Route::get('alertas', [EstoqueController::class, 'alertas']);
        Route::get('lotes', [EstoqueController::class, 'porLote']);
        Route::get('/', [EstoqueController::class, 'index']);
    });

    // ------------------------ Modulo 1: Lotes (2o registro operacional)
    // O unico grupo de rotas com verbos de escrita de dados operacionais.
    Route::get('lotes/proximo-codigo', [LoteController::class, 'proximoCodigo']);
    Route::apiResource('lotes', LoteController::class);

    // ------------------------------- Modulo 2: Rastreabilidade (derivado)
    // So leitura: a rastreabilidade ja foi registrada junto com o lote.
    Route::prefix('rastreabilidade')->group(function () {
        Route::get('jusante', [RastreabilidadeController::class, 'jusante']);
        Route::get('busca', [RastreabilidadeController::class, 'busca']);
        // Por ultimo: "jusante" e "busca" nao podem ser lidos como codigo.
        Route::get('lote/{codigoLote}', [RastreabilidadeController::class, 'montante']);
    });

    // ------------------------------ Modulo 3: Gestao de custos (derivado)
    // Nao ha lancamento de custo: os valores vem do registro do lote.
    Route::get('custos', [CustoController::class, 'index']);
    Route::get('custos/lote/{lote}', [CustoController::class, 'doLote']);

    // ---------------------------- Modulo 4: Painel gerencial (derivado)
    // Os seis indicadores, calculados a cada consulta. Nao ha tabela de
    // indicadores nem lancamento: o painel nao pede dado nenhum.
    Route::prefix('indicadores')->group(function () {
        Route::get('series', [IndicadorController::class, 'series']);
        Route::get('comparativo', [IndicadorController::class, 'comparativo']);
        Route::get('/', [IndicadorController::class, 'index']);
    });

    Route::prefix('relatorios')->group(function () {
        Route::get('producao', [RelatorioController::class, 'producao']);
        Route::get('custos', [RelatorioController::class, 'custos']);
    });
});
