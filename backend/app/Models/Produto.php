<?php

namespace App\Models;

use App\Models\Concerns\PertenceAEmpresa;
use App\Services\CodigoRecebimentoService;
use App\Support\BuscaSemAcento;
use Database\Factories\ProdutoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Produto extends Model
{
    /** @use HasFactory<ProdutoFactory> */
    use HasFactory, PertenceAEmpresa;

    protected $table = 'produtos';

    protected $attributes = [
        'ativo' => true,
        'destaque' => false,
    ];

    protected $fillable = [
        'nome',
        'unidade_medida',
        'descricao',
        'ativo',
        'destaque',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'destaque' => 'boolean',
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
    public function scopeEmDestaque(Builder $query): void
    {
        $query->where('destaque', true);
    }

    /** @param Builder<Produto> $query */
    public function scopeBusca(Builder $query, ?string $termo): void
    {
        BuscaSemAcento::aplicar($query, ['nome'], $termo);
    }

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

        $sigla = strtoupper(str_pad($sigla, 3, 'X'));

        return $sigla === CodigoRecebimentoService::PREFIXO ? 'ENX' : $sigla;
    }
}
