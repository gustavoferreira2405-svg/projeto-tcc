<?php

namespace App\Models;

use Database\Factories\LoteMateriaPrimaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Consumo de materia-prima em um lote de producao.
 *
 * A origem (numero do lote, procedencia, fornecedor) nao vive mais aqui: fica
 * no Recebimento, gravada uma vez so. Antes era repetida em cada linha, e duas
 * linhas da MESMA entrega podiam divergir.
 *
 * O que permanece aqui e o que pertence ao consumo: quanto foi usado, se e a
 * materia-prima principal do lote, e o custo. O custo_unitario e uma fotografia
 * do preco no momento do lote — corrigir o preco de um recebimento depois nao
 * pode reescrever o custo de lotes ja fechados.
 */
class LoteMateriaPrima extends Model
{
    /** @use HasFactory<LoteMateriaPrimaFactory> */
    use HasFactory;

    protected $table = 'lote_materias_primas';

    protected $fillable = [
        'lote_id',
        'recebimento_id',
        'materia_prima_id',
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

    /** @return BelongsTo<Recebimento, $this> */
    public function recebimento(): BelongsTo
    {
        return $this->belongsTo(Recebimento::class);
    }

    /** @return BelongsTo<MateriaPrima, $this> */
    public function materiaPrima(): BelongsTo
    {
        return $this->belongsTo(MateriaPrima::class);
    }
}
