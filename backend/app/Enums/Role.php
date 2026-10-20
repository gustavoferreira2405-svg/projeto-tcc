<?php

namespace App\Enums;

use InvalidArgumentException;

enum Role: string
{
    case Funcionario = 'funcionario';

    case Gerente = 'gerente';

    case Administrador = 'administrador';

    public function rotulo(): string
    {
        return match ($this) {
            self::Funcionario => 'Funcionário',
            self::Gerente => 'Gerente',
            self::Administrador => 'Administrador',
        };
    }

    public function pode(string $permissao): bool
    {
        return in_array($this, self::niveisCom($permissao), true);
    }

    /** @return list<string> */
    public function permissoes(): array
    {
        $lista = [];

        foreach (config('permissoes') as $recurso => $acoes) {
            foreach ($acoes as $acao => $niveis) {
                if (in_array($this, $niveis, true)) {
                    $lista[] = "{$recurso}.{$acao}";
                }
            }
        }

        return $lista;
    }

    public function telaInicial(): string
    {
        return $this->pode('painel.ver') ? 'painel' : 'inicio';
    }

    /** @return list<self> */
    public static function niveisCom(string $permissao): array
    {
        [$recurso, $acao] = array_pad(explode('.', $permissao, 2), 2, null);
        $niveis = config('permissoes')[$recurso][$acao] ?? null;

        if ($niveis === null) {
            throw new InvalidArgumentException("Permissão desconhecida: {$permissao}");
        }

        return $niveis;
    }

    /** @return list<string> */
    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
