<?php

namespace App\Models;

use Database\Factories\ProdutoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Produto extends Model
{
    /** @use HasFactory<ProdutoFactory> */
    use HasFactory;

    protected $table = 'produtos';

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
        'descricao',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
        ];
    }

    /** @return HasMany<Lote, $this> */
    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }

    /** @param Builder<Produto> $query */
    public function scopeAtivos(Builder $query): void
    {
        $query->where('ativo', true);
    }

    /** @param Builder<Produto> $query */
    public function scopeBusca(Builder $query, ?string $termo): void
    {
        $query->when($termo, fn (Builder $q) => $q->where('nome', 'ilike', '%'.$termo.'%'));
    }

    /**
     * Sigla de 3 letras usada na composicao do codigo do lote.
     *
     * Precisa distinguir produtos da mesma familia ("Polpa de Manga" e
     * "Polpa de Acerola" nao podem colidir), entao combina a inicial da
     * primeira palavra com as duas primeiras da ultima, ignorando conectivos:
     *   "Polpa de Manga"   -> PMA
     *   "Polpa de Acerola" -> PAC
     *   "Iogurte"          -> IOG
     */
    public function sigla(): string
    {
        $conectivos = ['de', 'da', 'do', 'das', 'dos', 'e', 'com', 'em'];

        $palavras = collect(preg_split('/\s+/', Str::ascii($this->nome)) ?: [])
            ->map(fn (string $p) => preg_replace('/[^A-Za-z]/', '', $p) ?? '')
            ->reject(fn (string $p) => $p === '' || in_array(strtolower($p), $conectivos, true))
            ->values();

        if ($palavras->isEmpty()) {
            return 'PRD';
        }

        $sigla = $palavras->count() === 1
            ? substr($palavras->first(), 0, 3)
            : substr($palavras->first(), 0, 1).substr($palavras->last(), 0, 2);

        return strtoupper(str_pad($sigla, 3, 'X'));
    }
}
