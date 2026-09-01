<?php

namespace App\Http\Requests;

use App\Enums\UnidadeMedida;
use App\Models\MateriaPrima;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MateriaPrimaRequest extends FormRequest
{
    /**
     * A autorizacao vive aqui, e nao no controller, porque o authorize() do
     * FormRequest roda ANTES da validacao. No controller, um usuario sem
     * permissao receberia 422 com a lista de erros do formulario antes de
     * sequer ser barrado. Vazando o formato esperado e confundindo a tela.
     */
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
                Rule::unique('materias_primas', 'nome')->ignore($this->route('materiaPrima')),
            ],
            'unidade_medida' => ['required', Rule::in(UnidadeMedida::valores())],
            // Opcional: serve apenas para pre-preencher o formulario do lote.
            // O custo que entra nos calculos e o registrado na linha do lote.
            'custo_unitario_referencia' => ['nullable', 'numeric', 'min:0', 'max:'.Limites::VALOR_MAXIMO],
            // Opcional de proposito. Sem valor, a materia-prima nao entra no
            // alerta de reposicao: fruta in natura e comprada por demanda, e um
            // minimo ali dispararia aviso o tempo todo sem significar nada.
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
