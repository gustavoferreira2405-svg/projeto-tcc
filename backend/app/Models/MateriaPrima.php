<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MateriaPrima extends Model
{
    /** @use HasFactory<\Database\Factories\MateriaPrimaFactory> */
    use HasFactory;

    protected $table = 'materias_primas';

    protected $fillable = [
        'nome',
        'unidade_medida',
        'custo_unitario_referencia',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'custo_unitario_referencia' => 'decimal:4',
            'ativo' => 'boolean',
        ];
    }

    /** @return HasMany<LoteMateriaPrima, $this> */
    public function consumos(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class);
    }

    /** @param Builder<MateriaPrima> $query */
    public function scopeAtivas(Builder $query): void
    {
        $query->where('ativo', true);
    }

    /** @param Builder<MateriaPrima> $query */
    public function scopeBusca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where('nome', 'ilike', '%'.$termo.'%'));
    }
}
