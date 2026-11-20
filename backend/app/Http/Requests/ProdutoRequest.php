<?php

namespace App\Http\Requests;

use App\Enums\UnidadeMedida;
use App\Models\Produto;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdutoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registro = $this->route('produto');

        return $registro instanceof Produto
            ? $this->user()->can('update', $registro)
            : $this->user()->can('create', Produto::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:'.Limites::NOME_MAXIMO,

                EmpresaAtual::unico('produtos', 'nome')->ignore($this->route('produto')),
            ],
            'unidade_medida' => ['required', Rule::in(UnidadeMedida::valores())],
            'descricao' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],
            'ativo' => ['boolean'],
            'destaque' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nome')) {
            $this->merge(['nome' => trim((string) $this->input('nome'))]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'nome.unique' => 'Já existe um produto com este nome.',
            'unidade_medida.in' => 'Escolha uma unidade de medida da lista.',
        ];
    }
}
