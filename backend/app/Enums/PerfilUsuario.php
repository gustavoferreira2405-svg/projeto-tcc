<?php

namespace App\Enums;

enum PerfilUsuario: string
{
    /** Acesso total, incluindo gestao de usuarios e exclusao de lotes. */
    case Admin = 'admin';

    /** Cadastros, lotes e todas as consultas gerenciais. */
    case Gestor = 'gestor';

    /** Registra e consulta lotes. Nao altera cadastros nem usuarios. */
    case Operador = 'operador';

    public function rotulo(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Gestor => 'Gestor',
            self::Operador => 'Operador',
        };
    }

    /** Pode criar, editar e inativar produtos, materias-primas e fornecedores. */
    public function gerenciaCadastros(): bool
    {
        return $this !== self::Operador;
    }

    /** Pode criar, editar e listar usuarios. */
    public function gerenciaUsuarios(): bool
    {
        return $this === self::Admin;
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
