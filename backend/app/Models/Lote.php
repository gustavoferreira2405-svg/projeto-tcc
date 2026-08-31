<?php

namespace App\Models;

use Database\Factories\LoteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Entidade central. Um unico registro de lote gera, por derivacao,
 * a rastreabilidade, os custos e os seis indicadores gerenciais.
 */
class Lote extends Model
{
    /** @use HasFactory<LoteFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'lotes';

    protected $fillable = [
        'codigo_lote',
        'produto_id',
        'quantidade_produzida',
        'unidade_medida',
        'data_fabricacao',
        'data_validade',
        'observacoes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'quantidade_produzida' => 'decimal:4',
            'data_fabricacao' => 'date',
            'data_validade' => 'date',
        ];
    }

    /** @return BelongsTo<Produto, $this> */
    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produto::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<LoteMateriaPrima, $this> */
    public function materiasPrimas(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class);
    }

    /**
     * Apenas a materia-prima principal — base do rendimento e do desperdicio.
     *
     * Existe como relacao propria para que as agregacoes possam somar so essa
     * parcela por subconsulta (withSum), sem carregar as linhas em memoria.
     *
     * @return HasMany<LoteMateriaPrima, $this>
     */
    public function materiasPrimasPrincipais(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class)->where('principal', true);
    }

    /** @return HasMany<LoteCusto, $this> */
    public function custos(): HasMany
    {
        return $this->hasMany(LoteCusto::class);
    }

    /** Linha de materia-prima que serve de base ao rendimento/desperdicio. */
    public function materiaPrimaPrincipal(): ?LoteMateriaPrima
    {
        return $this->materiasPrimas->firstWhere('principal', true);
    }

    /** @param Builder<Lote> $query */
    public function scopePeriodo(Builder $query, ?string $inicio, ?string $fim): void
    {
        $query->when($inicio, fn (Builder $q) => $q->whereDate('data_fabricacao', '>=', $inicio))
            ->when($fim, fn (Builder $q) => $q->whereDate('data_fabricacao', '<=', $fim));
    }

    /** @param Builder<Lote> $query */
    public function scopeDoProduto(Builder $query, int|string|null $produtoId): void
    {
        $query->when($produtoId, fn (Builder $q) => $q->where('produto_id', $produtoId));
    }
}
