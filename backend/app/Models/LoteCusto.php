<?php

namespace App\Models;

use App\Enums\TipoCusto;
use Database\Factories\LoteCustoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoteCusto extends Model
{
    /** @use HasFactory<LoteCustoFactory> */
    use HasFactory;

    protected $table = 'lote_custos';

    protected $fillable = [
        'lote_id',
        'tipo',
        'descricao',
        'valor',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCusto::class,
            'valor' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }
}
