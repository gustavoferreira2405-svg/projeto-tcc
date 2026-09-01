<?php

namespace App\Http\Requests;

use App\Enums\UnidadeMedida;
use App\Models\Produto;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdutoRequest extends FormRequest
{
    /**
     * A autorizacao vive aqui, e nao no controller, porque o authorize() do
     * FormRequest roda ANTES da validacao. No controller, um usuario sem
     * permissao receberia 422 com a lista de erros do formulario antes de
     * sequer ser barrado — vazando o formato esperado e confundindo a tela.
     */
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
                // Nomes repetidos tornariam o painel ambiguo ("Polpa de Manga"
                // aparecendo duas vezes com numeros diferentes).
                Rule::unique('produtos', 'nome')->ignore($this->route('produto')),
            ],
            'unidade_medida' => ['required', Rule::in(UnidadeMedida::valores())],
            'descricao' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],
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
            'nome.unique' => 'Já existe um produto com este nome.',
            'unidade_medida.in' => 'Escolha uma unidade de medida da lista.',
        ];
    }
}
