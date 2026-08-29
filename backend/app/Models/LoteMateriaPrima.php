<?php

namespace App\Models;

use Database\Factories\LoteMateriaPrimaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consumo de materia-prima em um lote.
 *
 * Carrega ao mesmo tempo o consumo (indicadores), a origem (rastreabilidade)
 * e o custo de MP (gestao de custos) — a partir de um unico registro.
 */
class LoteMateriaPrima extends Model
{
    /** @use HasFactory<LoteMateriaPrimaFactory> */
    use HasFactory;

    protected $table = 'lote_materias_primas';

    protected $fillable = [
        'lote_id',
        'materia_prima_id',
        'fornecedor_id',
        'lote_mp',
        'procedencia',
        'principal',
        'quantidade_utilizada',
        'custo_unitario',
        'custo_total',
    ];

    protected function casts(): array
    {
        return [
            'principal' => 'boolean',
            'quantidade_utilizada' => 'decimal:4',
            'custo_unitario' => 'decimal:4',
            'custo_total' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Lote, $this> */
    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class);
    }

    /** @return BelongsTo<MateriaPrima, $this> */
    public function materiaPrima(): BelongsTo
    {
        return $this->belongsTo(MateriaPrima::class);
    }

    /** @return BelongsTo<Fornecedor, $this> */
    public function fornecedor(): BelongsTo
    {
        return $this->belongsTo(Fornecedor::class);
    }
}
