<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ConfirmaAvisos;
use App\Models\Recebimento;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class RecebimentoRequest extends FormRequest
{
    use ConfirmaAvisos;

    public function authorize(): Response
    {
        $recebimento = $this->route('recebimento');

        return $recebimento instanceof Recebimento
            ? Gate::forUser($this->user())->inspect('update', $recebimento)
            : Gate::forUser($this->user())->inspect('create', Recebimento::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'materia_prima_id' => ['required', 'integer', EmpresaAtual::existe('materias_primas')],
            'numero_lote' => [
                'required',
                'string',
                'max:'.Limites::NUMERO_LOTE_MAXIMO,

                EmpresaAtual::unico('recebimentos', 'numero_lote')
                    ->where('materia_prima_id', $this->input('materia_prima_id'))
                    ->ignore($this->route('recebimento')),
            ],
            'fornecedor_id' => ['nullable', 'integer', EmpresaAtual::existe('fornecedores')],
            'procedencia' => ['required', 'string', 'max:'.Limites::PROCEDENCIA_MAXIMA],
            'documento_fiscal' => ['nullable', 'string', 'max:'.Limites::DOCUMENTO_FISCAL_MAXIMO],
            'quantidade_recebida' => [
                'nullable',
                'numeric',
                'min:'.Limites::QUANTIDADE_MINIMA,
                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],

            'custo_unitario' => $this->route('recebimento') && $this->user()->cannot('ver-custos')
                ? ['exclude']
                : ['required', 'numeric', 'min:0', 'max:'.Limites::VALOR_MAXIMO],
            'data_recebimento' => [
                'nullable',
                'date',
                'after_or_equal:'.Limites::dataMinima(),
                'before_or_equal:'.Limites::hoje()->toDateString(),
            ],
            'data_validade' => [
                'nullable',
                'date',
                'after_or_equal:data_recebimento',
                'before_or_equal:'.Limites::dataMaxima(),
            ],
            'observacoes' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],

            ...$this->regrasDaConfirmacao(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->naoReduzirAbaixoDoConsumido($validator);
        });
    }

    private function naoReduzirAbaixoDoConsumido(Validator $validator): void
    {
        $recebimento = $this->route('recebimento');
        $novaQuantidade = $this->input('quantidade_recebida');

        if (! $recebimento instanceof Recebimento || $novaQuantidade === null) {
            return;
        }

        $consumido = (float) $recebimento->consumos()->sum('quantidade_utilizada');

        if ((float) $novaQuantidade < $consumido) {
            $validator->errors()->add(
                'quantidade_recebida',
                "Este lote já teve {$consumido} consumido(s) na produção. "
                    .'A quantidade recebida não pode ser menor que isso.',
            );
        }
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('numero_lote')) {
            $this->merge(['numero_lote' => trim((string) $this->input('numero_lote'))]);
        }

        if ($this->has('documento_fiscal')) {
            $documento = trim((string) $this->input('documento_fiscal'));
            $this->merge(['documento_fiscal' => $documento === '' ? null : $documento]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'numero_lote.unique' => 'Já existe um recebimento desta matéria-prima com este número de lote.',
            'quantidade_recebida.min' => 'A quantidade recebida deve ser maior que zero.',
            'quantidade_recebida.max' => 'A quantidade recebida é alta demais. Confira o valor.',
            'custo_unitario.min' => 'O preço não pode ser negativo.',
            'custo_unitario.max' => 'O preço por unidade é alto demais. Confira o valor.',
            'data_recebimento.before_or_equal' => 'A data de recebimento não pode estar no futuro.',
            'data_recebimento.after_or_equal' => 'A data de recebimento é antiga demais. Confira o ano digitado.',
            'data_validade.after_or_equal' => 'A validade não pode ser anterior ao recebimento.',
            'data_validade.before_or_equal' => 'A validade está longe demais. Confira o ano digitado.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'materia_prima_id' => 'matéria-prima',
            'numero_lote' => 'número do lote',
            'fornecedor_id' => 'fornecedor',
            'documento_fiscal' => 'nota fiscal',
            'quantidade_recebida' => 'quantidade recebida',
            'custo_unitario' => 'custo unitário',
            'data_recebimento' => 'data de recebimento',
            'data_validade' => 'data de validade',
        ];
    }
}
