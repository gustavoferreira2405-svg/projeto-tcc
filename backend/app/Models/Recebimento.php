<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Services\CodigoRecebimentoService;
use App\Support\BuscaSemAcento;
use Database\Factories\RecebimentoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recebimento extends Model
{
    /** @use HasFactory<RecebimentoFactory> */
    use HasFactory, PertenceAEmpresa;

    protected $table = 'recebimentos';

    protected $fillable = [
        'materia_prima_id',
        'numero_lote',
        'fornecedor_id',
        'procedencia',
        'documento_fiscal',
        'chave_nfe',
        'quantidade_recebida',
        'custo_unitario',
        'data_recebimento',
        'data_validade',
        'observacoes',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'quantidade_recebida' => 'decimal:4',
            'custo_unitario' => 'decimal:4',
            'data_recebimento' => 'date',
            'data_validade' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Recebimento $recebimento): void {
            $recebimento->setAttribute('codigo', app(CodigoRecebimentoService::class)->gerar($recebimento));
        });

        static::updating(function (Recebimento $recebimento): void {
            if ($recebimento->isDirty('codigo') && $recebimento->getOriginal('codigo') !== null) {
                throw new \LogicException('O código do recebimento não muda depois de gerado.');
            }
        });
    }

    public function empresaHerdada(): ?int
    {
        return $this->empresaDe(MateriaPrima::class, $this->materia_prima_id);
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

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<LoteMateriaPrima, $this> */
    public function consumos(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class)->whereHas('lote');
    }

    public function saldo(): ?float
    {
        if ($this->quantidade_recebida === null) {
            return null;
        }

        $consumido = $this->relationLoaded('consumos')
            ? $this->consumos->sum(fn ($c) => (float) $c->quantidade_utilizada)
            : (float) $this->consumos()->sum('quantidade_utilizada');

        return round((float) $this->quantidade_recebida - $consumido, 4);
    }

    /** @param Builder<Recebimento> $query */
    public function scopeBusca(Builder $query, ?string $termo): void
    {
        BuscaSemAcento::aplicar($query, ['codigo', 'numero_lote', 'procedencia', 'documento_fiscal'], $termo);
    }

    /** @param Builder<Recebimento> $query */
    public function scopeComSaldo(Builder $query): void
    {
        $query->whereNotNull('quantidade_recebida')

            ->whereRaw('quantidade_recebida > (
                select coalesce(sum(c.quantidade_utilizada), 0)
                  from lote_materias_primas c
                  join lotes l on l.id = c.lote_id and l.deleted_at is null
                 where c.recebimento_id = recebimentos.id
            )');
    }
}
