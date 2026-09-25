<?php

namespace App\Http\Resources;

use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Empresa */
class EmpresaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'razao_social' => $this->razao_social,
            'nome_fantasia' => $this->nome_fantasia,
            'nome_exibicao' => $this->nomeDeExibicao(),
            'cnpj' => $this->cnpj,
            'cnpj_formatado' => $this->cnpjFormatado(),
            'inscricao_estadual' => $this->inscricao_estadual,
            'registro_orgao' => $this->registro_orgao?->value,
            'registro_orgao_rotulo' => $this->registro_orgao?->rotulo(),
            'registro_numero' => $this->registro_numero,
            'registro_formatado' => $this->registroFormatado(),
            'cep' => $this->cep,
            'logradouro' => $this->logradouro,
            'numero' => $this->numero,
            'complemento' => $this->complemento,
            'bairro' => $this->bairro,
            'municipio' => $this->municipio,
            'uf' => $this->uf,
            'endereco_formatado' => $this->enderecoFormatado(),
            'telefone' => $this->telefone,
            'email' => $this->email,
            'responsavel_tecnico' => $this->responsavel_tecnico,
            'responsavel_registro' => $this->responsavel_registro,
        ];
    }
}
