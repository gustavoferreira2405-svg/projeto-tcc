<?php

namespace App\Http\Requests;

use App\Models\Lote;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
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

    private function loteEmEdicao(): ?Lote
    {
        $lote = $this->route('lote');

        return $lote instanceof Lote ? $lote : null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'produto_id' => ['required', 'integer', Rule::exists('produtos', 'id')],
            'quantidade_produzida' => [
                'required',
                'numeric',
                // min, e nao gt:0. O valor 0,00001 passa em gt:0 mas a coluna
                // numeric(14,4) o arredonda para zero, criando um lote que
                // produziu nada e deixa o custo unitario indefinido.
                'min:'.Limites::QUANTIDADE_MINIMA,
                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],
            'data_fabricacao' => [
                'required',
                'date',
                'after_or_equal:'.Limites::dataMinima(),
                'before_or_equal:today',
            ],
            'data_validade' => [
                'nullable',
                'date',
                'after_or_equal:data_fabricacao',
                'before_or_equal:'.Limites::dataMaxima(),
            ],
            'observacoes' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],

            // Um lote sem materia-prima nao teria rastreabilidade nem custo:
            // pelo menos uma linha e obrigatoria.
            'materias_primas' => ['required', 'array', 'min:1', 'max:50'],
            // O operador escolhe o RECEBIMENTO, nao a materia-prima solta. A
            // origem, o fornecedor e o preco vem de la. Nada disso e
            // redigitado, o que elimina a divergencia entre lotes que usam a
            // mesma entrega.
            'materias_primas.*.recebimento_id' => ['required', 'integer', Rule::exists('recebimentos', 'id')],
            'materias_primas.*.principal' => ['boolean'],
            'materias_primas.*.quantidade_utilizada' => [
                'required',
                'numeric',
                'min:'.Limites::QUANTIDADE_MINIMA,
                // O teto existe para o custo_total derivado (quantidade x
                // preco) caber em numeric(14,2). Ver App\Support\Limites.
                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],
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
            $this->validarSaldoDisponivel($validator);

            if ($this->loteEmEdicao() === null) {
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
     * O mesmo recebimento duas vezes no mesmo lote e quase sempre erro de
     * digitacao, e dobraria o consumo registrado daquela entrega.
     */
    private function validarLinhasRepetidas(Validator $validator): void
    {
        $linhas = $this->input('materias_primas');

        if (! is_array($linhas)) {
            return;
        }

        $vistos = [];

        foreach ($linhas as $indice => $linha) {
            $recebimentoId = $linha['recebimento_id'] ?? null;

            if ($recebimentoId !== null && isset($vistos[$recebimentoId])) {
                $validator->errors()->add(
                    "materias_primas.{$indice}.recebimento_id",
                    'Este lote de matéria-prima já foi lançado nesta produção. Some as quantidades em uma linha só.',
                );
            }

            $vistos[$recebimentoId] = true;
        }
    }

    /**
     * Nao se pode consumir mais do que entrou.
     *
     * Esta e a regra que torna o estoque real: o saldo nao e um numero mantido
     * em paralelo que pode divergir da producao. Ele restringe a producao no
     * momento do registro.
     *
     * Recebimentos sem quantidade conhecida (reconstituidos do historico) nao
     * sao verificados: sem o total recebido nao ha saldo contra o que comparar,
     * e barrar o lancamento seria pior do que aceita-lo.
     */
    private function validarSaldoDisponivel(Validator $validator): void
    {
        $linhas = $this->input('materias_primas');

        if (! is_array($linhas) || $linhas === []) {
            return;
        }

        $loteEmEdicao = $this->loteEmEdicao();

        $recebimentos = Recebimento::with('materiaPrima')
            ->whereIn('id', array_filter(array_column($linhas, 'recebimento_id')))
            ->withSum('consumos as total_consumido', 'quantidade_utilizada')
            ->get()
            ->keyBy('id');

        // Numa edicao, o consumo do proprio lote sera substituido. Considera-lo
        // faria o lote competir com a sua propria versao anterior.
        $consumoDoProprioLote = $loteEmEdicao === null
            ? collect()
            : $loteEmEdicao->materiasPrimas()
                ->selectRaw('recebimento_id, sum(quantidade_utilizada) as usado')
                ->groupBy('recebimento_id')
                ->pluck('usado', 'recebimento_id');

        foreach ($linhas as $indice => $linha) {
            $recebimento = $recebimentos[$linha['recebimento_id'] ?? null] ?? null;

            if ($recebimento === null || $recebimento->quantidade_recebida === null) {
                continue;
            }

            $jaConsumido = (float) ($recebimento->total_consumido ?? 0)
                - (float) ($consumoDoProprioLote[$recebimento->id] ?? 0);

            $disponivel = round((float) $recebimento->quantidade_recebida - $jaConsumido, 4);
            $solicitado = (float) ($linha['quantidade_utilizada'] ?? 0);

            if ($solicitado > $disponivel) {
                $unidade = $recebimento->materiaPrima->unidade_medida;
                $validator->errors()->add(
                    "materias_primas.{$indice}.quantidade_utilizada",
                    "O lote {$recebimento->numero_lote} tem apenas {$this->numero($disponivel)} {$unidade} "
                        ."em saldo, e você lançou {$this->numero($solicitado)} {$unidade}.",
                );
            }
        }
    }

    /**
     * Cadastro inativo nao pode entrar em lote novo, mas continua valendo em
     * lote antigo. Inativar nao pode reescrever o historico.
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

        $inativas = $this->materiasPrimasInativasDosRecebimentos($linhas);

        foreach ($linhas as $indice => $linha) {
            $nome = $inativas[$linha['recebimento_id'] ?? null] ?? null;

            if ($nome !== null) {
                $validator->errors()->add(
                    "materias_primas.{$indice}.recebimento_id",
                    "A matéria-prima {$nome} está inativa e não pode ser usada em novos lotes.",
                );
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $linhas
     * @return Collection<int, string>
     */
    private function materiasPrimasInativasDosRecebimentos(array $linhas): Collection
    {
        return Recebimento::with('materiaPrima')
            ->whereIn('id', array_filter(array_column($linhas, 'recebimento_id')))
            ->get()
            ->filter(fn (Recebimento $r) => ! $r->materiaPrima->ativo)
            ->mapWithKeys(fn (Recebimento $r) => [$r->id => $r->materiaPrima->nome]);
    }

    private function numero(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 4, ',', '.'), '0'), ',');
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'materias_primas.required' => 'Informe pelo menos uma matéria-prima utilizada no lote.',
            'materias_primas.min' => 'Informe pelo menos uma matéria-prima utilizada no lote.',
            'data_fabricacao.before_or_equal' => 'A data de fabricação não pode estar no futuro.',
            'data_fabricacao.after_or_equal' => 'A data de fabricação é antiga demais. Confira o ano digitado.',
            'data_validade.before_or_equal' => 'A validade está longe demais. Confira o ano digitado.',
            'quantidade_produzida.min' => 'A quantidade produzida deve ser maior que zero.',
            'quantidade_produzida.max' => 'A quantidade produzida é alta demais para um lote. Confira o valor.',
            'materias_primas.*.quantidade_utilizada.min' => 'A quantidade utilizada deve ser maior que zero.',
            'materias_primas.*.quantidade_utilizada.max' => 'A quantidade utilizada é alta demais. Confira o valor.',
            'data_validade.after_or_equal' => 'A data de validade não pode ser anterior à data de fabricação.',
            'materias_primas.*.recebimento_id.required' => 'Escolha o lote de matéria-prima consumido.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'materias_primas.*.recebimento_id' => 'lote de matéria-prima',
            'materias_primas.*.quantidade_utilizada' => 'quantidade utilizada',
        ];
    }
}
