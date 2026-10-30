<?php

namespace App\Http\Requests;

use App\Support\ConteudoDaEtiqueta;
use App\Support\EmpresaAtual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LerEtiquetaRequest extends FormRequest
{
    public const USO_LOTE = 'lote';

    public const USO_EXPEDICAO = 'expedicao';

    public const USO_RASTREABILIDADE = 'rastreabilidade';

    public function authorize(): bool
    {
        return $this->user()->can('ler-etiquetas');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'conteudo' => ['required', 'string', 'max:'.ConteudoDaEtiqueta::TAMANHO_MAXIMO],
            'uso' => ['required', 'string', Rule::in([self::USO_LOTE, self::USO_EXPEDICAO, self::USO_RASTREABILIDADE])],
            'data' => ['nullable', 'date'],
            'lote_id' => ['nullable', 'integer', EmpresaAtual::existe('lotes')],
            'expedicao_id' => ['nullable', 'integer', EmpresaAtual::existe('expedicoes')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'conteudo.required' => 'Leia a etiqueta ou digite o código.',
            'conteudo.max' => 'Este QR Code não é uma etiqueta do sistema.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'conteudo' => 'conteúdo da etiqueta',
            'uso' => 'tela da leitura',
            'data' => 'data de referência',
            'lote_id' => 'lote em edição',
            'expedicao_id' => 'expedição em edição',
        ];
    }
}
