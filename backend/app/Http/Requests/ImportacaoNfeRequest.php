<?php

namespace App\Http\Requests;

use App\Models\Recebimento;
use App\Services\ImportacaoNfeService;
use App\Support\EmpresaAtual;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

class ImportacaoNfeRequest extends FormRequest
{
    public const ITENS_MAXIMOS = 200;

    public function authorize(): bool
    {
        return $this->user()->can('create', Recebimento::class);
    }

    private function informaCusto(): bool
    {
        return $this->user()->can('ver-custos');
    }

    /** @return array<string, mixed> */
    public function dadosParaGravar(): array
    {
        $dados = $this->validated();

        if (! $this->informaCusto()) {
            $lidos = app(ImportacaoNfeService::class)->valoresDaLeitura($this->user(), $dados['leitura']);

            if ($lidos === null) {
                throw ValidationException::withMessages([
                    'leitura' => 'A leitura da nota expirou. Envie o arquivo XML de novo.',
                ]);
            }

            foreach ($dados['itens'] as $posicao => $item) {
                $lido = $lidos[$item['indice']] ?? null;

                if ($lido === null) {
                    throw ValidationException::withMessages([
                        "itens.{$posicao}.indice" => 'Este item não faz parte da nota lida. Envie o arquivo XML de novo.',
                    ]);
                }

                $dados['itens'][$posicao]['custo_unitario'] = round($lido['valor_total'] / (float) $item['quantidade_recebida'], 4);
            }
        }

        unset($dados['leitura']);
        $dados['itens'] = array_map(fn (array $item) => Arr::except($item, ['indice']), $dados['itens']);

        return $dados;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $regras = [
            'fornecedor_id' => ['nullable', 'integer', EmpresaAtual::existe('fornecedores')],
            'fornecedor_novo' => ['nullable', 'array'],
            'fornecedor_novo.nome' => ['required_with:fornecedor_novo', 'string', 'max:'.Limites::NOME_MAXIMO],
            'fornecedor_novo.documento' => ['nullable', 'string', 'max:'.Limites::DOCUMENTO_MAXIMO],
            'fornecedor_novo.contato' => ['nullable', 'string', 'max:'.Limites::NOME_MAXIMO],
            'documento_fiscal' => ['required', 'string', 'max:'.Limites::DOCUMENTO_FISCAL_MAXIMO],
            'chave_nfe' => ['nullable', 'string', 'regex:/^\d{44}$/'],
            'data_recebimento' => [
                'required',
                'date',
                'after_or_equal:'.Limites::dataMinima(),
                'before_or_equal:'.Limites::hoje()->toDateString(),
            ],
            'itens' => ['required', 'array', 'min:1', 'max:'.self::ITENS_MAXIMOS],
            'itens.*.materia_prima_id' => ['required', 'integer', EmpresaAtual::existe('materias_primas')],
            'itens.*.numero_lote' => ['required', 'string', 'max:'.Limites::NUMERO_LOTE_MAXIMO],
            'itens.*.procedencia' => ['required', 'string', 'max:'.Limites::PROCEDENCIA_MAXIMA],
            'itens.*.quantidade_recebida' => [
                'required',
                'numeric',
                'min:'.Limites::QUANTIDADE_MINIMA,
                'max:'.Limites::QUANTIDADE_MAXIMA,
            ],
            'leitura' => [$this->informaCusto() ? 'nullable' : 'required', 'string', 'max:64'],
            'itens.*.indice' => [$this->informaCusto() ? 'nullable' : 'required', 'integer', 'min:0'],
            'itens.*.custo_unitario' => $this->informaCusto()
                ? ['required', 'numeric', 'min:0', 'max:'.Limites::VALOR_MAXIMO]
                : ['exclude'],
            'itens.*.data_validade' => [
                'nullable',
                'date',
                'after_or_equal:data_recebimento',
                'before_or_equal:'.Limites::dataMaxima(),
            ],
            'itens.*.observacoes' => ['nullable', 'string', 'max:'.Limites::TEXTO_LONGO_MAXIMO],
        ];

        foreach ((array) $this->input('itens', []) as $indice => $item) {
            $regras["itens.{$indice}.numero_lote"][] = EmpresaAtual::unico('recebimentos', 'numero_lote')
                ->where('materia_prima_id', is_array($item) ? ($item['materia_prima_id'] ?? null) : null);
        }

        return $regras;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $vistos = [];

            foreach ((array) $this->input('itens', []) as $indice => $item) {
                $chave = ($item['materia_prima_id'] ?? '').'|'.mb_strtolower($item['numero_lote'] ?? '');

                if (isset($vistos[$chave])) {
                    $validator->errors()->add(
                        "itens.{$indice}.numero_lote",
                        'Este lote da mesma matéria-prima já aparece em outro item desta nota.',
                    );
                }

                $vistos[$chave] = true;
            }
        });
    }

    protected function prepareForValidation(): void
    {
        $itens = array_map(function ($item) {
            if (! is_array($item)) {
                return $item;
            }

            $item['numero_lote'] = trim((string) ($item['numero_lote'] ?? ''));
            $item['observacoes'] = filled($item['observacoes'] ?? null) ? trim($item['observacoes']) : null;

            return $item;
        }, (array) $this->input('itens', []));

        $this->merge(['itens' => $itens]);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'itens.required' => 'Escolha pelo menos um item da nota para registrar.',
            'itens.max' => 'A nota tem itens demais para uma importação só.',
            'itens.*.numero_lote.unique' => 'Já existe um recebimento desta matéria-prima com este número de lote.',
            'itens.*.quantidade_recebida.min' => 'A quantidade deve ser maior que zero.',
            'itens.*.quantidade_recebida.max' => 'A quantidade é alta demais. Confira a conversão de unidade.',
            'itens.*.custo_unitario.max' => 'O preço por unidade é alto demais. Confira a conversão de unidade.',
            'itens.*.data_validade.after_or_equal' => 'A validade não pode ser anterior ao recebimento.',
            'data_recebimento.before_or_equal' => 'A data de recebimento não pode estar no futuro.',
            'chave_nfe.regex' => 'A chave de acesso da nota não está no formato de 44 dígitos.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'fornecedor_id' => 'fornecedor',
            'fornecedor_novo.nome' => 'nome do fornecedor',
            'documento_fiscal' => 'nota fiscal',
            'data_recebimento' => 'data de recebimento',
            'itens.*.materia_prima_id' => 'matéria-prima',
            'itens.*.numero_lote' => 'número do lote',
            'itens.*.procedencia' => 'procedência',
            'itens.*.quantidade_recebida' => 'quantidade',
            'itens.*.custo_unitario' => 'preço por unidade',
            'itens.*.data_validade' => 'validade',
        ];
    }
}
