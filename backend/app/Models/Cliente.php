<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use HasFactory, PertenceAEmpresa;

    protected $table = 'clientes';

    protected $attributes = [
        'ativo' => true,
    ];

    protected $fillable = [
        'nome',
        'documento',
        'municipio',
        'uf',
        'contato',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    /** @return HasMany<Expedicao, $this> */
    public function expedicoes(): HasMany
    {
        return $this->hasMany(Expedicao::class);
    }

    /** @param Builder<Cliente> $query */
    public function scopeBusca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where(
            fn (Builder $grupo) => $grupo
                ->where('nome', 'ilike', '%'.$termo.'%')
                ->orWhere('documento', 'ilike', '%'.$termo.'%')
                ->orWhere('municipio', 'ilike', '%'.$termo.'%')
        ));
    }

    public function localidade(): ?string
    {
        $local = trim(($this->municipio ?? '').'/'.($this->uf ?? ''), '/');

        return $local === '' ? null : $local;
    }
}
