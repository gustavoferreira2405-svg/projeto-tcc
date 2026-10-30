<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('ver-custos', fn (User $usuario) => $usuario->pode('custos.ver'));
        Gate::define('ver-painel', fn (User $usuario) => $usuario->pode('painel.ver'));
        Gate::define('gerenciar-usuarios', fn (User $usuario) => $usuario->pode('usuarios.gerenciar'));
        Gate::define('ver-auditoria', fn (User $usuario) => $usuario->pode('auditoria.ver'));
        Gate::define('imprimir-etiquetas', fn (User $usuario) => $usuario->pode('etiquetas.imprimir'));
        Gate::define('ler-etiquetas', fn (User $usuario) => $usuario->pode('etiquetas.ler'));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(config('acesso.login_tentativas_por_minuto'))
            ->by(mb_strtolower(trim((string) $request->input('email'))).'|'.$request->ip()));

        Sanctum::authenticateAccessTokensUsing(function (PersonalAccessToken $token, bool $valido): bool {
            if (! $valido) {
                return false;
            }

            $minutos = (int) config('acesso.inatividade_minutos');
            $ultimoUso = $token->last_used_at ?? $token->created_at;

            if ($minutos > 0 && $ultimoUso && $ultimoUso->lt(now()->subMinutes($minutos))) {
                $token->delete();

                return false;
            }

            return (bool) $token->tokenable?->ativo;
        });
    }
}
