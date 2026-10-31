<?php

namespace App\Http\Requests;

use App\Models\Cliente;
use App\Models\Expedicao;
use App\Models\Lote;
use App\Services\ProdutoAcabadoService;
use App\Support\EmpresaAtual;
use App\Support\Formato;
use App\Support\Limites;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class ExpedicaoRequest extends FormRequest
{
    public function authorize(): Response
    {
        $expedicao = $this->emEdicao();

        return $expedicao
            ? Gate::forUser($this->user())->inspect('update', $expedicao)
            : Gate::forUser($this->user())->inspect('create', Expedicao::class);
    }

    private function emEdicao(): ?Expedicao
    {
        $expedicao = $this->route('expedicao');

        return $expedicao instanceof Expedicao ? $expedicao : null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'integer', EmpresaAtual::existe('clientes')],
            'data_expedicao' => [
                'required',
                'date',
                'after_or_equal:'.Limites::dataMinima(),
                'before_or_equal:'.Limites::hoje()->toDateString(),
            ],
            'documento_fiscal' => ['nullable', 'string', 'max:60'],
            'observacoes' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],
            'itens' => ['required', 'array', 'min:1', 'max:50'],
            'itens.*.lote_id' => [
                'required',
                'integer',
                EmpresaAtual::existe('lotes')->whereNull('deleted_at'),
            ],
            'itens.*.quantidade' => [
                'required',
                'numeric',
                'min:'.Limites::QUANTIDADE_MINIMA,
                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['documento_fiscal', 'observacoes'] as $campo) {
            if ($this->has($campo)) {
                $valor = trim((string) $this->input($campo));
                $this->merge([$campo => $valor === '' ? null : $valor]);
            }
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validarLotesRepetidos($validator);
            $this->validarLotes($validator);

            if ($this->emEdicao() === null) {
                $this->validarClienteAtivo($validator);
            }
        });
    }

    private function validarLotesRepetidos(Validator $validator): void
    {
        $itens = $this->input('itens');

        if (! is_array($itens)) {
            return;
        }

        $vistos = [];

        foreach ($itens as $indice => $item) {
            $loteId = $item['lote_id'] ?? null;

            if ($loteId !== null && isset($vistos[$loteId])) {
                $validator->errors()->add(
                    "itens.{$indice}.lote_id",
                    'Este lote já está nesta expedição. Some as quantidades numa linha só.',
                );
            }

            $vistos[$loteId] = true;
        }
    }

    private function validarLotes(Validator $validator): void
    {
        $itens = $this->input('itens');
        $data = $this->input('data_expedicao');

        if (! is_array($itens) || $itens === [] || ! is_string($data) || strtotime($data) === false) {
            return;
        }

        $dataExpedicao = Carbon::parse($data)->startOfDay();
        $ids = array_values(array_filter(array_map(fn ($i) => $i['lote_id'] ?? null, $itens), 'is_numeric'));

        $lotes = Lote::whereIn('id', $ids)->get()->keyBy('id');
        $expedido = app(ProdutoAcabadoService::class)->expedidoPorLote($ids, $this->emEdicao()?->id);

        foreach ($itens as $indice => $item) {
            $lote = $lotes[$item['lote_id'] ?? null] ?? null;

            if ($lote === null) {
                continue;
            }

            if ($dataExpedicao->lt($lote->data_fabricacao)) {
                $validator->errors()->add(
                    "itens.{$indice}.lote_id",
                    "O lote {$lote->codigo_lote} foi fabricado em ".Formato::data($lote->data_fabricacao)
                        .', depois da data desta expedição.',
                );

                continue;
            }

            if ($lote->data_validade !== null && $dataExpedicao->gt($lote->data_validade)) {
                $validator->errors()->add(
                    "itens.{$indice}.lote_id",
                    "O lote {$lote->codigo_lote} venceu em ".Formato::data($lote->data_validade)
                        .'. Produto vencido não pode ser expedido.',
                );

                continue;
            }

            $disponivel = round((float) $lote->quantidade_produzida - ($expedido[$lote->id] ?? 0), 4);
            $solicitado = (float) ($item['quantidade'] ?? 0);

            if ($solicitado > $disponivel) {
                $validator->errors()->add(
                    "itens.{$indice}.quantidade",
                    "O lote {$lote->codigo_lote} tem {$this->quantidade($disponivel, $lote)} disponíveis, "
                        ."e você lançou {$this->quantidade($solicitado, $lote)}.",
                );
            }
        }
    }

    private function validarClienteAtivo(Validator $validator): void
    {
        $cliente = Cliente::find($this->input('cliente_id'));

        if ($cliente && ! $cliente->ativo) {
            $validator->errors()->add('cliente_id', 'Este cliente está inativo e não pode receber novas expedições.');
        }
    }

    private function quantidade(float $valor, Lote $lote): string
    {
        return Formato::numero($valor).' '.$lote->unidade_medida;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cliente_id.required' => 'Escolha o cliente que recebeu a mercadoria.',
            'data_expedicao.required' => 'Informe a data da expedição.',
            'data_expedicao.before_or_equal' => 'A data da expedição não pode estar no futuro.',
            'data_expedicao.after_or_equal' => 'A data da expedição é antiga demais. Confira o ano digitado.',
            'itens.required' => 'Informe pelo menos um lote expedido.',
            'itens.min' => 'Informe pelo menos um lote expedido.',
            'itens.*.lote_id.required' => 'Escolha o lote.',
            'itens.*.quantidade.required' => 'Informe a quantidade.',
            'itens.*.quantidade.min' => 'A quantidade deve ser maior que zero.',
            'itens.*.quantidade.max' => 'A quantidade é alta demais. Confira o valor.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'cliente_id' => 'cliente',
            'data_expedicao' => 'data da expedição',
            'documento_fiscal' => 'nota fiscal',
            'itens.*.lote_id' => 'lote',
            'itens.*.quantidade' => 'quantidade',
        ];
    }
}
