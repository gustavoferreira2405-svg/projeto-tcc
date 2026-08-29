<?php

namespace App\Models;

use Database\Factories\FornecedorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fornecedor extends Model
{
    /** @use HasFactory<FornecedorFactory> */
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
        // O grupo aninhado e obrigatorio: sem ele o orWhere escaparia de
        // qualquer outro filtro combinado na mesma consulta.
        $query->when($termo, fn (Builder $q) => $q->where(
            fn (Builder $grupo) => $grupo
                ->where('nome', 'ilike', '%'.$termo.'%')
                ->orWhere('documento', 'ilike', '%'.$termo.'%')
        ));
    }
}
