<?php

namespace App\Http\Requests;

use App\Enums\TipoCusto;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $lote = $this->route('lote');

        return $lote instanceof Lote
            ? $this->user()->can('update', $lote)
            : $this->user()->can('create', Lote::class);
    }

    private function ehEdicao(): bool
    {
        return $this->route('lote') instanceof Lote;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'produto_id' => ['required', 'integer', Rule::exists('produtos', 'id')],
            'quantidade_produzida' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'data_fabricacao' => ['required', 'date', 'before_or_equal:today'],
            'data_validade' => ['nullable', 'date', 'after_or_equal:data_fabricacao'],
            'observacoes' => ['nullable', 'string', 'max:2000'],

            // Um lote sem materia-prima nao teria rastreabilidade nem custo:
            // pelo menos uma linha e obrigatoria.
            'materias_primas' => ['required', 'array', 'min:1', 'max:50'],
            'materias_primas.*.materia_prima_id' => ['required', 'integer', Rule::exists('materias_primas', 'id')],
            'materias_primas.*.fornecedor_id' => ['nullable', 'integer', Rule::exists('fornecedores', 'id')],
            'materias_primas.*.lote_mp' => ['required', 'string', 'max:60'],
            'materias_primas.*.procedencia' => ['required', 'string', 'max:200'],
            'materias_primas.*.principal' => ['boolean'],
            'materias_primas.*.quantidade_utilizada' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'materias_primas.*.custo_unitario' => ['required', 'numeric', 'min:0', 'max:9999999999'],

            'custos' => ['nullable', 'array', 'max:50'],
            'custos.*.tipo' => ['required', Rule::in(TipoCusto::valores())],
            'custos.*.descricao' => ['required', 'string', 'max:200'],
            'custos.*.valor' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $materiasPrimas = $this->input('materias_primas');

        // Com uma unica materia-prima nao ha ambiguidade: ela e a principal.
        // Exigir a marcacao seria burocracia sem informacao nova.
        if (is_array($materiasPrimas) && count($materiasPrimas) === 1) {
            $materiasPrimas[0]['principal'] = true;
            $this->merge(['materias_primas' => $materiasPrimas]);
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validarMateriaPrimaPrincipal($validator);
            $this->validarLinhasRepetidas($validator);

            if (! $this->ehEdicao()) {
                $this->validarCadastrosAtivos($validator);
            }
        });
    }

    /**
     * Exatamente uma materia-prima principal: e ela que serve de base ao
     * rendimento e ao desperdicio. Nenhuma deixaria os dois indicadores nulos;
     * mais de uma tornaria a base do calculo ambigua.
     */
    private function validarMateriaPrimaPrincipal(Validator $validator): void
    {
        $linhas = $this->input('materias_primas');

        if (! is_array($linhas) || $linhas === []) {
            return;
        }

        $principais = array_keys(array_filter(
            $linhas,
            fn ($linha) => filter_var($linha['principal'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ));

        if (count($principais) === 0) {
            $validator->errors()->add(
                'materias_primas',
                'Marque qual matéria-prima é a principal. É ela que serve de base ao cálculo do rendimento.',
            );
        } elseif (count($principais) > 1) {
            $validator->errors()->add(
                'materias_primas',
                'Apenas uma matéria-prima pode ser a principal.',
            );
        }
    }

    /**
     * A mesma materia-prima com o mesmo lote de origem duas vezes no mesmo
     * lote e quase sempre erro de digitacao, e dobraria o consumo registrado.
     */
    private function validarLinhasRepetidas(Validator $validator): void
    {
        $linhas = $this->input('materias_primas');

        if (! is_array($linhas)) {
            return;
        }

        $vistos = [];

        foreach ($linhas as $indice => $linha) {
            $chave = ($linha['materia_prima_id'] ?? '').'|'.mb_strtolower(trim((string) ($linha['lote_mp'] ?? '')));

            if (isset($vistos[$chave])) {
                $validator->errors()->add(
                    "materias_primas.{$indice}.lote_mp",
                    'Esta matéria-prima já foi lançada com este mesmo lote de origem.',
                );
            }

            $vistos[$chave] = true;
        }
    }

    /**
     * Cadastro inativo nao pode entrar em lote novo, mas continua valendo em
     * lote antigo — inativar nao pode reescrever o historico.
     */
    private function validarCadastrosAtivos(Validator $validator): void
    {
        $produto = Produto::find($this->input('produto_id'));

        if ($produto && ! $produto->ativo) {
            $validator->errors()->add('produto_id', 'Este produto está inativo e não pode receber novos lotes.');
        }

        $linhas = $this->input('materias_primas');

        if (! is_array($linhas)) {
            return;
        }

        $inativas = MateriaPrima::whereIn('id', array_column($linhas, 'materia_prima_id'))
            ->where('ativo', false)
            ->pluck('nome', 'id');

        foreach ($linhas as $indice => $linha) {
            $nome = $inativas[$linha['materia_prima_id'] ?? null] ?? null;

            if ($nome !== null) {
                $validator->errors()->add(
                    "materias_primas.{$indice}.materia_prima_id",
                    "A matéria-prima {$nome} está inativa e não pode ser usada em novos lotes.",
                );
            }
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'materias_primas.required' => 'Informe pelo menos uma matéria-prima utilizada no lote.',
            'materias_primas.min' => 'Informe pelo menos uma matéria-prima utilizada no lote.',
            'quantidade_produzida.gt' => 'A quantidade produzida deve ser maior que zero.',
            'data_fabricacao.before_or_equal' => 'A data de fabricação não pode estar no futuro.',
            'data_validade.after_or_equal' => 'A data de validade não pode ser anterior à data de fabricação.',
            'materias_primas.*.quantidade_utilizada.gt' => 'A quantidade utilizada deve ser maior que zero.',
            'materias_primas.*.custo_unitario.min' => 'O custo unitário não pode ser negativo.',
            'custos.*.valor.min' => 'O valor do custo não pode ser negativo.',
            'custos.*.tipo.in' => 'Escolha um tipo de custo da lista.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'materias_primas.*.materia_prima_id' => 'matéria-prima',
            'materias_primas.*.fornecedor_id' => 'fornecedor',
            'materias_primas.*.lote_mp' => 'lote da matéria-prima',
            'materias_primas.*.procedencia' => 'procedência',
            'materias_primas.*.quantidade_utilizada' => 'quantidade utilizada',
            'materias_primas.*.custo_unitario' => 'custo unitário',
            'custos.*.tipo' => 'tipo de custo',
            'custos.*.descricao' => 'descrição do custo',
            'custos.*.valor' => 'valor do custo',
        ];
    }
}
