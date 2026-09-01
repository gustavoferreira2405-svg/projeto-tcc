<?php

namespace App\Http\Requests;

use App\Models\Recebimento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RecebimentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $recebimento = $this->route('recebimento');

        return $recebimento instanceof Recebimento
            ? $this->user()->can('update', $recebimento)
            : $this->user()->can('create', Recebimento::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'materia_prima_id' => ['required', 'integer', Rule::exists('materias_primas', 'id')],
            'numero_lote' => [
                'required',
                'string',
                'max:60',
                // O par identifica a origem. Repetir criaria duas versoes da
                // mesma entrega e quebraria o saldo.
                Rule::unique('recebimentos', 'numero_lote')
                    ->where('materia_prima_id', $this->input('materia_prima_id'))
                    ->ignore($this->route('recebimento')),
            ],
            'fornecedor_id' => ['nullable', 'integer', Rule::exists('fornecedores', 'id')],
            'procedencia' => ['required', 'string', 'max:200'],
            'quantidade_recebida' => ['nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'custo_unitario' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'data_recebimento' => ['nullable', 'date', 'before_or_equal:today'],
            'data_validade' => ['nullable', 'date', 'after_or_equal:data_recebimento'],
            'observacoes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->naoReduzirAbaixoDoConsumido($validator);
        });
    }

    /**
     * A quantidade recebida nao pode ficar menor do que o que ja saiu para a
     * producao — isso produziria saldo negativo, que nao existe fisicamente e
     * indicaria erro de digitacao em algum dos dois lados.
     */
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
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'numero_lote.unique' => 'Já existe um recebimento desta matéria-prima com este número de lote.',
            'quantidade_recebida.gt' => 'A quantidade recebida deve ser maior que zero.',
            'data_recebimento.before_or_equal' => 'A data de recebimento não pode estar no futuro.',
            'data_validade.after_or_equal' => 'A validade não pode ser anterior ao recebimento.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'materia_prima_id' => 'matéria-prima',
            'numero_lote' => 'número do lote',
            'fornecedor_id' => 'fornecedor',
            'quantidade_recebida' => 'quantidade recebida',
            'custo_unitario' => 'custo unitário',
            'data_recebimento' => 'data de recebimento',
            'data_validade' => 'data de validade',
        ];
    }
}
