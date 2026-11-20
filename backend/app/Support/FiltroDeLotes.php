<?php

namespace App\Support;

use App\Models\Lote;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Builder;

class FiltroDeLotes
{
    public const MENSAGENS = [
        'produto_id.prohibited_if_accepted' => 'Escolha um produto ou os produtos em destaque, não os dois.',
    ];

    /** @param  array<string, mixed>  $filtros  data_inicio, data_fim, produto_id, em_destaque, lote_id */
    public function __construct(private readonly array $filtros = []) {}

    /** @return array<string, list<mixed>> */
    public static function regrasDoProduto(): array
    {
        return [
            'produto_id' => ['nullable', 'integer', EmpresaAtual::existe('produtos'), 'prohibited_if_accepted:em_destaque'],
            'em_destaque' => ['nullable', 'boolean'],
        ];
    }

    public function emDestaque(): bool
    {
        return filter_var($this->filtros['em_destaque'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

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
                $this->emDestaque(),
                fn (Builder $q) => $q->whereIn('produto_id', Produto::query()->emDestaque()->select('id')),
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
                'em_destaque' => $this->emDestaque() ? true : null,
                'lote_id' => $this->filtros['lote_id'] ?? null,
            ],
            fn ($valor) => $valor !== null,
        );
    }
}
