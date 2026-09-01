<?php

namespace App\Models;

use Database\Factories\RecebimentoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * O lote de materia-prima recebido do fornecedor.
 *
 * E o SEGUNDO e ultimo registro operacional do sistema, ao lado do lote de
 * producao. Nao pode ser derivado da producao porque comprar materia-prima e
 * um evento anterior e externo a ela — sem ele, o saldo de estoque nao tem
 * primeiro termo.
 *
 * Do recebimento derivam: o saldo do lote, o saldo da materia-prima, o alerta
 * de estoque minimo, o giro e o aviso de validade proxima.
 */
class Recebimento extends Model
{
    /** @use HasFactory<RecebimentoFactory> */
    use HasFactory;

    protected $table = 'recebimentos';

    protected $fillable = [
        'materia_prima_id',
        'numero_lote',
        'fornecedor_id',
        'procedencia',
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

    /**
     * Linhas de consumo que sairam deste recebimento.
     *
     * Filtra por lote existente: um lote excluido (soft delete) nao consumiu
     * nada de fato — a materia-prima volta ao saldo. Sem o whereHas, um lote
     * lancado por engano e depois removido continuaria descontando do estoque,
     * e o saldo divergiria do que o painel e os custos enxergam.
     *
     * @return HasMany<LoteMateriaPrima, $this>
     */
    public function consumos(): HasMany
    {
        return $this->hasMany(LoteMateriaPrima::class)->whereHas('lote');
    }

    /**
     * Saldo do lote: o que entrou menos o que ja foi consumido.
     *
     * Devolve null quando a quantidade recebida e desconhecida — caso dos
     * recebimentos reconstituidos do historico. Null significa "nao da para
     * saber", que e diferente de zero.
     */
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
        $query->when($termo, fn (Builder $q) => $q->where(
            fn (Builder $grupo) => $grupo
                ->where('numero_lote', 'ilike', '%'.$termo.'%')
                ->orWhere('procedencia', 'ilike', '%'.$termo.'%')
        ));
    }

    /** Lotes que ainda tem saldo conhecido e maior que zero. */
    /** @param Builder<Recebimento> $query */
    public function scopeComSaldo(Builder $query): void
    {
        $query->whereNotNull('quantidade_recebida')
            // O join com lotes e o "deleted_at is null" fazem aqui o mesmo
            // papel do whereHas em consumos(): lote excluido nao consome.
            ->whereRaw('quantidade_recebida > (
                select coalesce(sum(c.quantidade_utilizada), 0)
                  from lote_materias_primas c
                  join lotes l on l.id = c.lote_id and l.deleted_at is null
                 where c.recebimento_id = recebimentos.id
            )');
    }
}
