<?php

namespace App\Models;

use Database\Factories\MateriaPrimaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MateriaPrima extends Model
{
    /** @use HasFactory<MateriaPrimaFactory> */
    use HasFactory;

    protected $table = 'materias_primas';

    /**
     * Default explicito na instancia. O default do banco so vale no INSERT,
     * entao sem isto o model recem-criado devolveria ativo = null na resposta.
     */
    protected $attributes = [
        'ativo' => true,
    ];

    protected $fillable = [
        'nome',
        'unidade_medida',
        'custo_unitario_referencia',
        'estoque_minimo',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'custo_unitario_referencia' => 'decimal:4',
            'estoque_minimo' => 'decimal:4',
            'ativo' => 'boolean',
        ];
    }

    /**
     * Consumo desta materia-prima nos lotes de producao.
     *
     * Ignora lotes excluidos: um lote removido nao consumiu nada de fato, e
     * mante-lo na conta faria o saldo divergir do painel e dos custos.
     *
     * @return HasMany<LoteMateriaPrima, $this>
     */
    public function consumos(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class)->whereHas('lote');
    }

    /** Entregas recebidas desta materia-prima — a origem do saldo. */
    /** @return HasMany<Recebimento, $this> */
    public function recebimentos(): HasMany
    {
        return $this->hasMany(Recebimento::class);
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
