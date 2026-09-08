<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
         * Nao ha para onde redirecionar um visitante nao autenticado.
         *
         * O Laravel, por padrao, tenta enviar quem nao esta logado para a rota
         * chamada "login". Numa aplicacao web ela existe; aqui nao, porque a
         * tela de login vive no front-end em Vue. A tentativa de gerar essa URL
         * estourava antes mesmo de virar AuthenticationException, e o cliente
         * recebia 500 com a pilha de chamadas.
         *
         * Devolvendo null, o Laravel desiste do redirecionamento e lanca a
         * excecao de autenticacao, que o handler em withExceptions converte no
         * 401 que a API deve responder.
         */
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * Sem token, a resposta e 401, e nao um erro de servidor.
         *
         * O comportamento padrao do Laravel para visitante nao autenticado e
         * redirecionar para a rota chamada "login". Ela existe numa aplicacao
         * web tradicional, mas nao aqui: esta e uma API pura, e a tela de
         * login vive no front-end.
         *
         * Sem este tratamento, quem abrisse /api/indicadores direto no
         * navegador (sem o cabecalho Accept que o Vue envia) recebia 500 com a
         * pilha de chamadas exposta, em vez de um 401 limpo.
         */
        $exceptions->render(function (AuthenticationException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => 'Não autenticado. Faça login para acessar este recurso.',
            ], 401);
        });

        /*
         * Registro inexistente responde em portugues, sem revelar a classe.
         *
         * O Laravel devolvia "No query results for model [App\Models\Lote]":
         * ingles, e pior, expondo a estrutura interna do codigo para quem so
         * digitou um codigo de lote errado. Aparecia ao consultar um lote que
         * nao existe na rastreabilidade.
         *
         * A mensagem generica e proposital: dizer qual entidade faltou nao
         * ajuda quem esta na tela e ajuda quem esta sondando a API.
         */
        $exceptions->render(function (NotFoundHttpException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $ehRegistro = $erro->getPrevious() instanceof ModelNotFoundException;

            return response()->json([
                'message' => $ehRegistro
                    ? 'Registro não encontrado. Confira o código informado.'
                    : 'Endereço não encontrado.',
            ], 404);
        });

        /*
         * Metodo nao permitido: as rotas de leitura recusam escrita.
         *
         * E o que acontece ao tentar POST em estoque, rastreabilidade, custos
         * ou indicadores, que sao modulos derivados e nao aceitam gravacao.
         */
        $exceptions->render(function (MethodNotAllowedHttpException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => 'Esta operação não é permitida neste endereço.',
            ], 405);
        });

        /*
         * Sem permissao. A mensagem do Laravel vem em ingles quando a Policy
         * recusa sem texto proprio.
         */
        $exceptions->render(function (AuthorizationException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $mensagem = $erro->getMessage();

            return response()->json([
                'message' => ($mensagem === '' || $mensagem === 'This action is unauthorized.')
                    ? 'Você não tem permissão para esta ação.'
                    : $mensagem,
            ], 403);
        });

        /*
         * Tentativas demais. A mensagem do Laravel e fixa em ingles e nao
         * passa pelo tradutor, entao precisa ser trocada aqui.
         *
         * Acontece no login, que aceita seis tentativas por minuto. Informar
         * quantos segundos faltam evita que a pessoa fique tentando as cegas.
         */
        $exceptions->render(function (ThrottleRequestsException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $segundos = (int) ($erro->getHeaders()['Retry-After'] ?? 0);

            return response()->json([
                'message' => $segundos > 0
                    ? "Tentativas demais. Aguarde {$segundos} segundos e tente de novo."
                    : 'Tentativas demais. Aguarde um momento e tente de novo.',
            ], 429, $erro->getHeaders());
        });

        /*
         * Erro de banco nunca chega ao cliente com o SQL dentro.
         *
         * Por padrao, com APP_DEBUG ligado, uma QueryException devolve a query
         * completa, o host, a porta e o nome do banco. Isso e util no terminal
         * e inaceitavel numa resposta HTTP: entrega a estrutura das tabelas a
         * quem so mandou um formulario.
         *
         * O detalhe vai para o log, onde o desenvolvedor o encontra; o cliente
         * recebe o que consegue usar.
         */
        $exceptions->render(function (QueryException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            Log::error('Falha de banco em '.$request->method().' '.$request->path(), [
                'sqlstate' => $erro->getCode(),
                'mensagem' => $erro->getMessage(),
            ]);

            // 22003 = numeric_value_out_of_range. E erro do dado enviado, nao
            // do servidor: 422 com o campo provavel ajuda mais que um 500 mudo.
            if ($erro->getCode() === '22003') {
                return response()->json([
                    'message' => 'Algum valor informado é grande demais para ser calculado. Confira as quantidades e os preços.',
                ], 422);
            }

            return response()->json([
                'message' => 'Não foi possível concluir a operação. Tente novamente; se persistir, avise o administrador.',
            ], 500);
        });
    })->create();
