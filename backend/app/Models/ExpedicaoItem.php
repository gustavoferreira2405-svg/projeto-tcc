<?php

namespace App\Models;

use Database\Factories\ExpedicaoItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpedicaoItem extends Model
{
    /** @use HasFactory<ExpedicaoItemFactory> */
    use HasFactory;

    protected $table = 'expedicao_itens';

    protected $fillable = [
        'expedicao_id',
        'lote_id',
        'quantidade',
    ];

    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:4',
        ];
    }

    /** @return BelongsTo<Expedicao, $this> */
    public function expedicao(): BelongsTo
    {
        return $this->belongsTo(Expedicao::class);
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }
}
