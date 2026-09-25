<?php

namespace App\Http\Requests;

use App\Enums\UnidadeMedida;
use App\Models\MateriaPrima;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MateriaPrimaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $registro = $this->route('materiaPrima');

        return $registro instanceof MateriaPrima
            ? $this->user()->can('update', $registro)
            : $this->user()->can('create', MateriaPrima::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nome' => [
                'required',
                'string',
                'max:'.Limites::NOME_MAXIMO,
                EmpresaAtual::unico('materias_primas', 'nome')->ignore($this->route('materiaPrima')),
            ],
            'unidade_medida' => ['required', Rule::in(UnidadeMedida::valores())],

            'custo_unitario_referencia' => ['nullable', 'numeric', 'min:0', 'max:'.Limites::VALOR_MAXIMO],

            'estoque_minimo' => ['nullable', 'numeric', 'min:0', 'max:'.Limites::QUANTIDADE_MAXIMA],
            'ativo' => ['boolean'],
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
            'nome.unique' => 'Já existe uma matéria-prima com este nome.',
            'unidade_medida.in' => 'Escolha uma unidade de medida da lista.',
            'custo_unitario_referencia.min' => 'O custo de referência não pode ser negativo.',
            'estoque_minimo.min' => 'O estoque mínimo não pode ser negativo.',
        ];
    }
}
