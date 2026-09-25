<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use Database\Factories\ExpedicaoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expedicao extends Model
{
    /** @use HasFactory<ExpedicaoFactory> */
    use HasFactory, PertenceAEmpresa, SoftDeletes;

    protected $table = 'expedicoes';

    protected $fillable = [
        'cliente_id',
        'data_expedicao',
        'documento_fiscal',
        'observacoes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'data_expedicao' => 'date',
        ];
    }

    public function empresaHerdada(): ?int
    {
        return $this->empresaDe(Cliente::class, $this->cliente_id);
    }

    /** @return BelongsTo<Cliente, $this> */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<ExpedicaoItem, $this> */
    public function itens(): HasMany
    {
        return $this->hasMany(ExpedicaoItem::class);
    }

    public function quantidadeTotal(): float
    {
        return round($this->itens->sum(fn (ExpedicaoItem $item) => (float) $item->quantidade), 4);
    }
}
