<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ConfirmaAvisos;
use App\Models\Lote;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Services\ProdutoAcabadoService;
use App\Support\EmpresaAtual;
use App\Support\Formato;
use App\Support\Limites;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class LoteRequest extends FormRequest
{
    use ConfirmaAvisos;

    public function authorize(): Response
    {
        $lote = $this->route('lote');

        return $lote instanceof Lote
            ? Gate::forUser($this->user())->inspect('update', $lote)
            : Gate::forUser($this->user())->inspect('create', Lote::class);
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
            'produto_id' => ['required', 'integer', EmpresaAtual::existe('produtos')],
            'quantidade_produzida' => [
                'required',
                'numeric',

                'min:'.Limites::QUANTIDADE_MINIMA,
                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],
            'data_fabricacao' => [
                'required',
                'date',
                'after_or_equal:'.Limites::dataMinima(),
                'before_or_equal:'.Limites::hoje()->toDateString(),
            ],
            'data_validade' => [
                'nullable',
                'date',
                'after_or_equal:data_fabricacao',
                'before_or_equal:'.Limites::dataMaxima(),
            ],
            'observacoes' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],

            'materias_primas' => ['required', 'array', 'min:1', 'max:50'],

            'materias_primas.*.recebimento_id' => ['required', 'integer', EmpresaAtual::existe('recebimentos')],
            'materias_primas.*.principal' => ['boolean'],
            'materias_primas.*.quantidade_utilizada' => [
                'required',
                'numeric',
                'min:'.Limites::QUANTIDADE_MINIMA,

                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],

            ...$this->regrasDaConfirmacao(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $materiasPrimas = $this->input('materias_primas');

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
            $this->validarValidadeDasEntregas($validator);
            $this->validarSaldoDisponivel($validator);

            if ($this->loteEmEdicao() === null) {
                $this->validarCadastrosAtivos($validator);
            } else {
                $this->validarProducaoJaExpedida($validator);
            }
        });
    }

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

    private function validarValidadeDasEntregas(Validator $validator): void
    {
        $linhas = $this->input('materias_primas');
        $data = $this->input('data_fabricacao');

        if (! is_array($linhas) || $linhas === [] || ! is_string($data) || strtotime($data) === false) {
            return;
        }

        $dataFabricacao = Carbon::parse($data)->startOfDay();
        $ids = array_values(array_filter(array_map(fn ($l) => $l['recebimento_id'] ?? null, $linhas), 'is_numeric'));
        $recebimentos = Recebimento::whereIn('id', $ids)->get()->keyBy('id');

        foreach ($linhas as $indice => $linha) {
            $recebimento = $recebimentos[$linha['recebimento_id'] ?? null] ?? null;

            if ($recebimento?->data_validade !== null && $dataFabricacao->gt($recebimento->data_validade)) {
                $validator->errors()->add(
                    "materias_primas.{$indice}.recebimento_id",
                    "O lote {$recebimento->numero_lote} venceu em ".Formato::data($recebimento->data_validade)
                        .', antes da data de fabricação. Matéria-prima vencida não pode ser usada.',
                );
            }
        }
    }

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

    private function validarProducaoJaExpedida(Validator $validator): void
    {
        $lote = $this->loteEmEdicao();
        $novaQuantidade = $this->input('quantidade_produzida');

        if ($lote === null || ! is_numeric($novaQuantidade)) {
            return;
        }

        $expedido = app(ProdutoAcabadoService::class)->expedidoPorLote([$lote->id])[$lote->id] ?? 0.0;

        if ((float) $novaQuantidade < $expedido) {
            $validator->errors()->add(
                'quantidade_produzida',
                'Deste lote já saíram '.$this->numero($expedido)." {$lote->unidade_medida} para clientes. "
                    .'A quantidade produzida não pode ficar abaixo disso.',
            );
        }
    }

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
