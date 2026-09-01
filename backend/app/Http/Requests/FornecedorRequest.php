<?php

namespace App\Http\Requests;

use App\Models\Fornecedor;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FornecedorRequest extends FormRequest
{
    /**
     * A autorizacao vive aqui, e nao no controller, porque o authorize() do
     * FormRequest roda ANTES da validacao. No controller, um usuario sem
     * permissao receberia 422 com a lista de erros do formulario antes de
     * sequer ser barrado — vazando o formato esperado e confundindo a tela.
     */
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
                Rule::unique('fornecedores', 'nome')->ignore($this->route('fornecedor')),
            ],
            // CNPJ ou CPF. Aceita com ou sem mascara; a formatacao e normalizada
            // na exibicao, nao no armazenamento.
            'documento' => [
                'nullable',
                'string',
                'max:'.Limites::DOCUMENTO_MAXIMO,
                Rule::unique('fornecedores', 'documento')->ignore($this->route('fornecedor')),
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

        // Campo enviado em branco vira null: sem isso, varios fornecedores com
        // documento "" colidiriam entre si na regra de unicidade.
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
