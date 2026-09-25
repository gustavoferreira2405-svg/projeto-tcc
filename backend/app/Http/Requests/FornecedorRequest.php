<?php

namespace App\Http\Requests;

use App\Models\Fornecedor;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;

class FornecedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registro = $this->route('fornecedor');

        return $registro instanceof Fornecedor
            ? $this->user()->can('update', $registro)
            : $this->user()->can('create', Fornecedor::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:'.Limites::NOME_MAXIMO,
                EmpresaAtual::unico('fornecedores', 'nome')->ignore($this->route('fornecedor')),
            ],

            'documento' => [
                'nullable',
                'string',
                'max:'.Limites::DOCUMENTO_MAXIMO,
                EmpresaAtual::unico('fornecedores', 'documento')->ignore($this->route('fornecedor')),
            ],
            'contato' => ['nullable', 'string', 'max:'.Limites::NOME_MAXIMO],
        ];
    }

    protected function prepareForValidation(): void
    {
        $normalizados = [];

        if ($this->has('nome')) {
            $normalizados['nome'] = trim((string) $this->input('nome'));
        }

        foreach (['documento', 'contato'] as $campo) {
            if ($this->has($campo)) {
                $valor = trim((string) $this->input($campo));
                $normalizados[$campo] = $valor === '' ? null : $valor;
            }
        }

        $this->merge($normalizados);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe um fornecedor com este nome.',
            'documento.unique' => 'Já existe um fornecedor com este documento.',
        ];
    }
}
