<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RedefinicaoDeSenha extends Notification
{
    public function __construct(public readonly string $token) {}

    /** @return array<int, string> */
    public function via(User $usuario): array
    {
        return ['mail'];
    }

    public function toMail(User $usuario): MailMessage
    {
        $minutos = config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Redefinição de senha')
            ->greeting('Olá, '.$usuario->name.'!')
            ->line('Recebemos um pedido para redefinir a senha da sua conta.')
            ->action('Criar uma nova senha', $this->url($usuario))
            ->line("O link vale por {$minutos} minutos e só pode ser usado uma vez.")
            ->line('Se não foi você que pediu, ignore este e-mail. Sua senha continua a mesma.')
            ->salutation('Equipe '.config('app.name'));
    }

    public function url(User $usuario): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/redefinir-senha?'.http_build_query([
            'token' => $this->token,
            'email' => $usuario->email,
        ]);
    }
}
