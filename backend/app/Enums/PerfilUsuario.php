<?php

namespace App\Enums;

enum PerfilUsuario: string
{
    case Admin = 'admin';

    case Gestor = 'gestor';

    case Operador = 'operador';

    public function rotulo(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Gestor => 'Gestor',
            self::Operador => 'Operador',
        };
    }

    public function gerenciaCadastros(): bool
    {
        return $this !== self::Operador;
    }

    public function gerenciaUsuarios(): bool
    {
        return $this === self::Admin;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
