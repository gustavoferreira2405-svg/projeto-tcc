<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Database\Factories\LoteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lote extends Model
{
    /** @use HasFactory<LoteFactory> */
    use HasFactory, PertenceAEmpresa, SoftDeletes;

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

    public function empresaHerdada(): ?int
    {
        return $this->empresaDe(Produto::class, $this->produto_id);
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

    /** @return HasMany<LoteMateriaPrima, $this> */
    public function materiasPrimasPrincipais(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class)
            ->whereIn('lote_materias_primas.materia_prima_id', function ($linhaPrincipal) {
                $linhaPrincipal->select('linha_principal.materia_prima_id')
                    ->from('lote_materias_primas as linha_principal')
                    ->whereColumn('linha_principal.lote_id', 'lote_materias_primas.lote_id')
                    ->where('linha_principal.principal', true);
            });
    }

    /** @return HasMany<ExpedicaoItem, $this> */
    public function itensExpedidos(): HasMany
    {
        return $this->hasMany(ExpedicaoItem::class)->whereHas('expedicao');
    }

    public function quantidadeExpedida(): float
    {
        if (array_key_exists('quantidade_expedida', $this->attributes)) {
            return round((float) $this->attributes['quantidade_expedida'], 4);
        }

        return round($this->relationLoaded('itensExpedidos')
            ? $this->itensExpedidos->sum(fn (ExpedicaoItem $item) => (float) $item->quantidade)
            : (float) $this->itensExpedidos()->sum('quantidade'), 4);
    }

    public function saldoDeProduto(): float
    {
        return round((float) $this->quantidade_produzida - $this->quantidadeExpedida(), 4);
    }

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
