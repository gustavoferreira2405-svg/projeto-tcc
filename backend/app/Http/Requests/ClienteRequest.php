<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use App\Support\RegrasDeConta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registro = $this->route('cliente');

        return $registro instanceof Cliente
            ? $this->user()->can('update', $registro)
            : $this->user()->can('create', Cliente::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:'.Limites::NOME_MAXIMO,
                EmpresaAtual::unico('clientes', 'nome')->ignore($this->route('cliente')),
            ],
            'documento' => [
                'nullable',
                'string',
                'max:'.Limites::DOCUMENTO_MAXIMO,
                EmpresaAtual::unico('clientes', 'documento')->ignore($this->route('cliente')),
            ],
            'municipio' => ['nullable', 'string', 'max:80'],
            'uf' => ['nullable', Rule::in(RegrasDeConta::UFS)],
            'contato' => ['nullable', 'string', 'max:'.Limites::NOME_MAXIMO],
            'ativo' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalizados = [];

        foreach (['nome', 'documento', 'municipio', 'uf', 'contato'] as $campo) {
            if ($this->has($campo)) {
                $valor = trim((string) $this->input($campo));
                $normalizados[$campo] = $valor === '' ? null : $valor;
            }
        }

        if (isset($normalizados['uf'])) {
            $normalizados['uf'] = strtoupper($normalizados['uf']);
        }

        $this->merge($normalizados);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe um cliente com este nome.',
            'documento.unique' => 'Já existe um cliente com este documento.',
            'uf.in' => 'Escolha a UF da lista.',
        ];
    }
}
