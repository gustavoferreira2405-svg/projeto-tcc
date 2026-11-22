<?php

use App\Http\Controllers\Api\AuditoriaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\ContaController;
use App\Http\Controllers\Api\CustoController;
use App\Http\Controllers\Api\EmpresaController;
use App\Http\Controllers\Api\EstoqueController;
use App\Http\Controllers\Api\EtiquetaController;
use App\Http\Controllers\Api\ExpedicaoController;
use App\Http\Controllers\Api\FornecedorController;
use App\Http\Controllers\Api\ImportacaoNfeController;
use App\Http\Controllers\Api\IndicadorController;
use App\Http\Controllers\Api\InicioController;
use App\Http\Controllers\Api\LoteController;
use App\Http\Controllers\Api\MateriaPrimaController;
use App\Http\Controllers\Api\OpcoesController;
use App\Http\Controllers\Api\OpcoesDeBuscaController;
use App\Http\Controllers\Api\ProdutoController;
use App\Http\Controllers\Api\RastreabilidadeController;
use App\Http\Controllers\Api\RecebimentoController;
use App\Http\Controllers\Api\RelatorioController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');

    Route::get('opcoes-de-cadastro', [ContaController::class, 'opcoes']);
    Route::post('registrar', [ContaController::class, 'registrar'])->middleware('throttle:5,1,cadastro');
    Route::post('esqueci-senha', [ContaController::class, 'esqueciSenha'])->middleware('throttle:5,1,esqueci-a-senha');
    Route::post('redefinir-senha', [ContaController::class, 'redefinirSenha'])->middleware('throttle:5,1,redefinir-senha');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('senha', [ContaController::class, 'alterarSenha'])->middleware('throttle:6,1,troca-de-senha');
        Route::put('perfil', [ContaController::class, 'atualizarPerfil']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('opcoes', OpcoesController::class)->middleware('permissao:cadastros.consultar');
    Route::get('inicio', InicioController::class)->middleware('permissao:inicio.ver');

    Route::get('empresa', [EmpresaController::class, 'show']);
    Route::put('empresa', [EmpresaController::class, 'update'])->middleware('permissao:configuracoes.editar');

    Route::middleware('permissao:usuarios.gerenciar')->group(function () {
        Route::apiResource('usuarios', UsuarioController::class)
            ->parameters(['usuarios' => 'usuario']);
    });

    Route::get('auditoria', [AuditoriaController::class, 'index'])->middleware('permissao:auditoria.ver');

    Route::controller(OpcoesDeBuscaController::class)->group(function () {
        Route::get('produtos/opcoes', 'produtos')->middleware('permissao:opcoes.produtos');
        Route::get('materias-primas/opcoes', 'materiasPrimas')->middleware('permissao:opcoes.materias_primas');
        Route::get('fornecedores/opcoes', 'fornecedores')->middleware('permissao:opcoes.fornecedores');
        Route::get('clientes/opcoes', 'clientes')->middleware('permissao:opcoes.clientes');
        Route::get('recebimentos/opcoes', 'recebimentos')->middleware('permissao:opcoes.recebimentos');
        Route::get('lotes/opcoes', 'lotes')->middleware('permissao:opcoes.lotes');
    });

    Route::prefix('etiquetas')->controller(EtiquetaController::class)->group(function () {
        Route::get('leitura', 'leitura')->middleware(['permissao:etiquetas.ler', 'throttle:60,1,etiquetas-leitura']);

        Route::middleware(['permissao:etiquetas.imprimir', 'throttle:20,1,etiquetas-impressao'])->group(function () {
            Route::get('folha', 'folha');
            Route::post('recebimentos', 'recebimentos');
            Route::post('lotes', 'lotes');
        });
    });

    foreach ([
        'produtos' => [ProdutoController::class, 'produto'],
        'materias-primas' => [MateriaPrimaController::class, 'materiaPrima'],
        'fornecedores' => [FornecedorController::class, 'fornecedor'],
        'clientes' => [ClienteController::class, 'cliente'],
    ] as $caminho => [$controller, $parametro]) {
        Route::apiResource($caminho, $controller)
            ->parameters([$caminho => $parametro])
            ->middlewareFor(['index', 'show'], 'permissao:cadastros.consultar')
            ->middlewareFor(['store', 'update', 'destroy'], 'permissao:cadastros.gerenciar');
    }

    Route::middleware('permissao:entradas.registrar')->group(function () {
        Route::post('recebimentos/nfe/leitura', [ImportacaoNfeController::class, 'leitura'])
            ->middleware('throttle:30,1,leitura-da-nfe');
        Route::post('recebimentos/nfe', [ImportacaoNfeController::class, 'store']);
    });
    Route::apiResource('recebimentos', RecebimentoController::class)
        ->middlewareFor(['index', 'show'], 'permissao:entradas.consultar')
        ->middlewareFor(['store', 'update'], 'permissao:entradas.registrar')
        ->middlewareFor('destroy', 'permissao:entradas.excluir');

    Route::apiResource('expedicoes', ExpedicaoController::class)
        ->parameters(['expedicoes' => 'expedicao'])
        ->middlewareFor(['index', 'show'], 'permissao:saidas.consultar')
        ->middlewareFor(['store', 'update'], 'permissao:saidas.registrar')
        ->middlewareFor('destroy', 'permissao:saidas.excluir');

    Route::get('lotes/proximo-codigo', [LoteController::class, 'proximoCodigo'])->middleware('permissao:lotes.registrar');
    Route::apiResource('lotes', LoteController::class)
        ->middlewareFor(['index', 'show'], 'permissao:lotes.consultar')
        ->middlewareFor(['store', 'update'], 'permissao:lotes.registrar')
        ->middlewareFor('destroy', 'permissao:lotes.excluir');

    Route::prefix('estoque')->middleware('permissao:estoque.consultar')->group(function () {
        Route::get('alertas', [EstoqueController::class, 'alertas']);
        Route::get('lotes', [EstoqueController::class, 'porLote']);
        Route::get('produtos', [EstoqueController::class, 'produtos']);
        Route::get('/', [EstoqueController::class, 'index']);
    });

    Route::prefix('rastreabilidade')->middleware('permissao:rastreabilidade.consultar')->group(function () {
        Route::get('jusante', [RastreabilidadeController::class, 'jusante']);
        Route::get('busca', [RastreabilidadeController::class, 'busca']);

        Route::get('lote/{codigoLote}', [RastreabilidadeController::class, 'montante']);
        Route::get('lote/{codigoLote}/pdf', [RastreabilidadeController::class, 'pdfDoLote'])
            ->middleware('throttle:20,1,pdf-da-rastreabilidade');
        Route::get('periodo/pdf', [RastreabilidadeController::class, 'pdfDoPeriodo'])
            ->middleware('throttle:20,1,pdf-da-rastreabilidade-do-periodo');
        Route::get('cliente/{cliente}', [RastreabilidadeController::class, 'cliente']);
    });

    Route::middleware('permissao:custos.ver')->group(function () {
        Route::get('custos', [CustoController::class, 'index']);
        Route::get('custos/lote/{lote}', [CustoController::class, 'doLote']);
    });

    Route::prefix('indicadores')->middleware('permissao:painel.ver')->group(function () {
        Route::get('series', [IndicadorController::class, 'series']);
        Route::get('comparativo', [IndicadorController::class, 'comparativo']);
        Route::get('/', [IndicadorController::class, 'index']);
    });

    Route::prefix('relatorios')->middleware('permissao:relatorios.ver')->group(function () {
        Route::get('producao', [RelatorioController::class, 'producao']);
        Route::get('custos', [RelatorioController::class, 'custos']);
        Route::get('periodo/pdf', [RelatorioController::class, 'pdfDoPeriodo'])
            ->middleware('throttle:20,1,pdf-do-periodo');
    });
});
