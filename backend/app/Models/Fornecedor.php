<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fornecedor extends Model
{
    /** @use HasFactory<\Database\Factories\FornecedorFactory> */
    use HasFactory;

    protected $table = 'fornecedores';

    protected $fillable = [
        'nome',
        'documento',
        'contato',
    ];

    /** @return HasMany<LoteMateriaPrima, $this> */
    public function fornecimentos(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class);
    }

    /** @param Builder<Fornecedor> $query */
    public function scopeBusca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q
            ->where('nome', 'ilike', '%'.$termo.'%')
            ->orWhere('documento', 'ilike', '%'.$termo.'%'));
    }
}
