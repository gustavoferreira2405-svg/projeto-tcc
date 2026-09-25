<?php

namespace App\Enums;

enum OrgaoDeRegistro: string
{
    case Mapa = 'MAPA';

    case Sif = 'SIF';

    case Sie = 'SIE';

    case Sim = 'SIM';

    case Visa = 'VISA';

    public function rotulo(): string
    {
        return match ($this) {
            self::Mapa => 'MAPA, registro de estabelecimento',
            self::Sif => 'SIF, inspeção federal',
            self::Sie => 'SIE, inspeção estadual',
            self::Sim => 'SIM, inspeção municipal',
            self::Visa => 'Vigilância Sanitária, alvará',
        };
    }

    /** @return array<int, string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<int, array{valor: string, rotulo: string}> */
    public static function opcoes(): array
    {
        return array_map(
            fn (self $orgao) => ['valor' => $orgao->value, 'rotulo' => $orgao->rotulo()],
            self::cases(),
        );
    }
}
