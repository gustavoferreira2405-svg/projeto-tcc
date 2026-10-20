<?php

namespace App\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

final class JanelaDeCorrecao
{
    public const MENSAGEM = 'Este registro não pode mais ser alterado por você. Peça a correção ao gerente.';

    /** @param  callable(): bool  $jaUsadoNaEtapaSeguinte */
    public static function decidir(User $usuario, Model $registro, string $recurso, callable $jaUsadoNaEtapaSeguinte): Response
    {
        if ($usuario->pode("{$recurso}.corrigir")) {
            return Response::allow();
        }

        if (! $usuario->pode("{$recurso}.corrigir_proprios")) {
            return Response::deny();
        }

        $aberta = (int) $registro->getAttribute('user_id') === $usuario->id
            && self::dentroDoPrazo($registro->getAttribute('created_at'))
            && ! $jaUsadoNaEtapaSeguinte();

        return $aberta ? Response::allow() : Response::deny(self::MENSAGEM);
    }

    public static function dentroDoPrazo(?DateTimeInterface $registradoEm): bool
    {
        if (! $registradoEm) {
            return false;
        }

        $fuso = config('acesso.fuso');
        $inicio = CarbonImmutable::now($fuso)
            ->startOfDay()
            ->subDays(max(0, (int) config('acesso.correcao_prazo_dias')));

        return CarbonImmutable::instance($registradoEm)->setTimezone($fuso)->greaterThanOrEqualTo($inicio);
    }
}
