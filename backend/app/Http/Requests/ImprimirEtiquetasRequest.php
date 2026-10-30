<?php

namespace App\Http\Requests;

use App\Services\EtiquetaService;
use App\Support\EmpresaAtual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ImprimirEtiquetasRequest extends FormRequest
{
    public const ETIQUETAS_MAXIMAS = 420;

    public function authorize(): bool
    {
        return $this->user()->can('imprimir-etiquetas');
    }

    public function ehDeLotes(): bool
    {
        return $this->route()?->getActionMethod() === 'lotes';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $existe = $this->ehDeLotes()
            ? EmpresaAtual::existe('lotes')->whereNull('deleted_at')
            : EmpresaAtual::existe('recebimentos');

        return [
            'itens' => ['required', 'array', 'min:1', 'max:'.self::ETIQUETAS_MAXIMAS],
            'itens.*' => ['array:id,copias'],
            'itens.*.id' => ['required', 'integer', 'distinct', $existe],
            'itens.*.copias' => ['required', 'integer', 'min:1', 'max:'.self::ETIQUETAS_MAXIMAS],
            'inicio' => ['nullable', 'integer', 'min:1', 'max:'.app(EtiquetaService::class)->etiquetasPorFolha()],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $itens = $this->input('itens');

            if (! is_array($itens) || $validator->errors()->hasAny(['itens', 'itens.*'])) {
                return;
            }

            $total = array_sum(array_map(fn (array $item) => (int) $item['copias'], $itens));

            if ($total > self::ETIQUETAS_MAXIMAS) {
                $validator->errors()->add('itens', $this->mensagemDoLimite($total));
            }
        });
    }

    /** @return list<array{id: int, copias: int}> */
    public function itens(): array
    {
        return array_map(
            fn (array $item) => ['id' => (int) $item['id'], 'copias' => (int) $item['copias']],
            array_values($this->validated('itens')),
        );
    }

    public function inicio(): int
    {
        return (int) ($this->validated('inicio') ?? 1);
    }

    private function mensagemDoLimite(?int $total = null): string
    {
        $pedido = $total === null ? '' : " Você pediu {$total}.";

        return 'Cada impressão pode ter até '.self::ETIQUETAS_MAXIMAS.' etiquetas.'.$pedido
            .' Diminua as cópias ou imprima em duas vezes.';
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $registro = $this->ehDeLotes() ? 'lote' : 'recebimento';
        $folha = app(EtiquetaService::class)->etiquetasPorFolha();

        return [
            'itens.required' => "Escolha pelo menos um {$registro} para imprimir.",
            'itens.min' => "Escolha pelo menos um {$registro} para imprimir.",
            'itens.max' => $this->mensagemDoLimite(),
            'itens.*.id.required' => "Escolha o {$registro}.",
            'itens.*.id.exists' => ucfirst($registro).' não encontrado nesta empresa.',
            'itens.*.id.distinct' => "Este {$registro} aparece duas vezes. Junte as cópias numa linha só.",
            'itens.*.copias.required' => 'Informe quantas cópias quer imprimir.',
            'itens.*.copias.integer' => 'Informe o número de cópias, sem vírgula.',
            'itens.*.copias.min' => 'Informe pelo menos uma cópia.',
            'itens.*.copias.max' => $this->mensagemDoLimite(),
            'inicio.integer' => "Escolha uma etiqueta de 1 a {$folha} da folha.",
            'inicio.min' => "Escolha uma etiqueta de 1 a {$folha} da folha.",
            'inicio.max' => "Escolha uma etiqueta de 1 a {$folha} da folha.",
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'itens' => 'registros',
            'itens.*.id' => $this->ehDeLotes() ? 'lote' : 'recebimento',
            'itens.*.copias' => 'cópias',
            'inicio' => 'primeira etiqueta',
        ];
    }
}
