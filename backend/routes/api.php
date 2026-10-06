<?php

use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\ContaController;
use App\Http\Controllers\Api\CustoController;
use App\Http\Controllers\Api\EmpresaController;
use App\Http\Controllers\Api\EstoqueController;
use App\Http\Controllers\Api\ExpedicaoController;
use App\Http\Controllers\Api\FornecedorController;
use App\Http\Controllers\Api\ImportacaoNfeController;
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

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::get('opcoes-de-cadastro', [ContaController::class, 'opcoes']);
    Route::post('registrar', [ContaController::class, 'registrar'])->middleware('throttle:5,1');
    Route::post('esqueci-senha', [ContaController::class, 'esqueciSenha'])->middleware('throttle:5,1');
    Route::post('redefinir-senha', [ContaController::class, 'redefinirSenha'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('senha', [ContaController::class, 'alterarSenha'])->middleware('throttle:6,1');
        Route::put('perfil', [ContaController::class, 'atualizarPerfil']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('opcoes', OpcoesController::class);

    Route::get('empresa', [EmpresaController::class, 'show']);
    Route::put('empresa', [EmpresaController::class, 'update']);

    Route::apiResource('usuarios', UsuarioController::class)
        ->parameters(['usuarios' => 'usuario']);
    Route::get('auditoria', [AuditoriaController::class, 'index']);

    Route::apiResource('produtos', ProdutoController::class);

    Route::apiResource('materias-primas', MateriaPrimaController::class)
        ->parameters(['materias-primas' => 'materiaPrima']);

    Route::apiResource('fornecedores', FornecedorController::class)
        ->parameters(['fornecedores' => 'fornecedor']);

    Route::post('recebimentos/nfe/leitura', [ImportacaoNfeController::class, 'leitura'])
        ->middleware('throttle:30,1');
    Route::post('recebimentos/nfe', [ImportacaoNfeController::class, 'store']);
    Route::apiResource('recebimentos', RecebimentoController::class);

    Route::apiResource('clientes', ClienteController::class);

    Route::apiResource('expedicoes', ExpedicaoController::class)
        ->parameters(['expedicoes' => 'expedicao']);

    Route::prefix('estoque')->group(function () {
        Route::get('alertas', [EstoqueController::class, 'alertas']);
        Route::get('lotes', [EstoqueController::class, 'porLote']);
        Route::get('produtos', [EstoqueController::class, 'produtos']);
        Route::get('/', [EstoqueController::class, 'index']);
    });

    Route::get('lotes/proximo-codigo', [LoteController::class, 'proximoCodigo']);
    Route::apiResource('lotes', LoteController::class);

    Route::prefix('rastreabilidade')->group(function () {
        Route::get('jusante', [RastreabilidadeController::class, 'jusante']);
        Route::get('busca', [RastreabilidadeController::class, 'busca']);

        Route::get('lote/{codigoLote}', [RastreabilidadeController::class, 'montante']);
        Route::get('lote/{codigoLote}/pdf', [RastreabilidadeController::class, 'pdfDoLote'])
            ->middleware('throttle:20,1');
        Route::get('cliente/{cliente}', [RastreabilidadeController::class, 'cliente']);
    });

    Route::get('custos', [CustoController::class, 'index']);
    Route::get('custos/lote/{lote}', [CustoController::class, 'doLote']);

    Route::prefix('indicadores')->group(function () {
        Route::get('series', [IndicadorController::class, 'series']);
        Route::get('comparativo', [IndicadorController::class, 'comparativo']);
        Route::get('/', [IndicadorController::class, 'index']);
    });

    Route::prefix('relatorios')->group(function () {
        Route::get('producao', [RelatorioController::class, 'producao']);
        Route::get('custos', [RelatorioController::class, 'custos']);
        Route::get('periodo/pdf', [RelatorioController::class, 'pdfDoPeriodo'])
            ->middleware('throttle:20,1');
    });
});
