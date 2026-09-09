<?php

namespace App\Support;

use App\Models\Lote;
use Illuminate\Database\Eloquent\Builder;

class FiltroDeLotes
{
    /** @param  array<string, mixed>  $filtros  data_inicio, data_fim, produto_id, lote_id */
    public function __construct(private readonly array $filtros = []) {}

    /** @param  array<string, mixed>  $filtros */
    public static function de(array $filtros): self
    {
        return new self($filtros);
    }

    /**
     * @param  Builder<Lote>  $query
     * @return Builder<Lote>
     */
    public function aplicar(Builder $query): Builder
    {
        return $query
            ->when(
                filled($this->filtros['data_inicio'] ?? null),
                fn (Builder $q) => $q->whereDate('data_fabricacao', '>=', $this->filtros['data_inicio']),
            )
            ->when(
                filled($this->filtros['data_fim'] ?? null),
                fn (Builder $q) => $q->whereDate('data_fabricacao', '<=', $this->filtros['data_fim']),
            )
            ->when(
                filled($this->filtros['produto_id'] ?? null),
                fn (Builder $q) => $q->where('produto_id', $this->filtros['produto_id']),
            )
            ->when(
                filled($this->filtros['lote_id'] ?? null),
                fn (Builder $q) => $q->where('id', $this->filtros['lote_id']),
            );
    }

    /** @return Builder<Lote> */
    public function consulta(): Builder
    {
        return $this->aplicar(Lote::query());
    }

    /** @return \Closure(Builder<Lote>): void */
    public function paraRelacaoLote(): \Closure
    {
        return function (Builder $query): void {
            $this->aplicar($query);
        };
    }

    /** @return array<string, mixed> */
    public function comoArray(): array
    {
        return array_filter(
            [
                'data_inicio' => $this->filtros['data_inicio'] ?? null,
                'data_fim' => $this->filtros['data_fim'] ?? null,
                'produto_id' => $this->filtros['produto_id'] ?? null,
                'lote_id' => $this->filtros['lote_id'] ?? null,
            ],
            fn ($valor) => $valor !== null,
        );
    }
}
