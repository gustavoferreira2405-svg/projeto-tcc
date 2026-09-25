<?php

namespace App\Models;

use App\Enums\OrgaoDeRegistro;
use App\Support\Cnpj;
use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;

    protected $table = 'empresas';

    protected $fillable = [
        'razao_social',
        'nome_fantasia',
        'cnpj',
        'inscricao_estadual',
        'registro_orgao',
        'registro_numero',
        'cep',
        'logradouro',
        'numero',
        'complemento',
        'bairro',
        'municipio',
        'uf',
        'telefone',
        'email',
        'responsavel_tecnico',
        'responsavel_registro',
    ];

    protected function casts(): array
    {
        return [
            'registro_orgao' => OrgaoDeRegistro::class,
        ];
    }

    /** @return Attribute<string, string> */
    protected function cnpj(): Attribute
    {
        return Attribute::make(set: fn (?string $valor) => Cnpj::limpar($valor));
    }

    /** @return Attribute<string|null, string|null> */
    protected function cep(): Attribute
    {
        return Attribute::make(set: fn (?string $valor) => $valor === null ? null : preg_replace('/\D/', '', $valor));
    }

    /** @return Attribute<string|null, string|null> */
    protected function uf(): Attribute
    {
        return Attribute::make(set: fn (?string $valor) => $valor === null ? null : strtoupper(trim($valor)));
    }

    /** @return HasMany<User, $this> */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function nomeDeExibicao(): string
    {
        return $this->nome_fantasia ?: $this->razao_social;
    }

    public function cnpjFormatado(): string
    {
        return Cnpj::formatar($this->cnpj);
    }

    public function cepFormatado(): ?string
    {
        if ($this->cep === null || strlen($this->cep) !== 8) {
            return $this->cep;
        }

        return substr($this->cep, 0, 5).'-'.substr($this->cep, 5);
    }

    public function enderecoFormatado(): string
    {
        $linha = trim($this->logradouro.', '.$this->numero, ', ');

        if ($this->complemento) {
            $linha .= ', '.$this->complemento;
        }

        $partes = array_filter([
            $linha,
            $this->bairro,
            trim($this->municipio.'/'.$this->uf, '/'),
            $this->cepFormatado() ? 'CEP '.$this->cepFormatado() : null,
        ]);

        return implode(' · ', $partes);
    }

    public function registroFormatado(): ?string
    {
        if ($this->registro_orgao === null) {
            return null;
        }

        return trim($this->registro_orgao->value.' '.$this->registro_numero);
    }
}
