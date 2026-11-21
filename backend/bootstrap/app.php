<?php

use App\Http\Middleware\ExigePermissao;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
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
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->alias(['permissao' => ExigePermissao::class]);

        if (filled($proxies = env('TRUSTED_PROXIES'))) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AuthenticationException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => 'Não autenticado. Faça login para acessar este recurso.',
            ], 401);
        });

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

        $exceptions->render(function (MethodNotAllowedHttpException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'message' => 'Esta operação não é permitida neste endereço.',
            ], 405);
        });

        $exceptions->render(function (AccessDeniedHttpException $erro, Request $request) {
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

        $exceptions->render(function (QueryException $erro, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            Log::error('Falha de banco em '.$request->method().' '.$request->path(), [
                'sqlstate' => $erro->getCode(),
                'mensagem' => $erro->getMessage(),
            ]);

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
