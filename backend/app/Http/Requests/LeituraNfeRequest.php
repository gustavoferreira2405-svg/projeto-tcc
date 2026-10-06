<?php

namespace App\Http\Requests;

use App\Models\Recebimento;
use Illuminate\Foundation\Http\FormRequest;

class LeituraNfeRequest extends FormRequest
{
    public const TAMANHO_MAXIMO_KB = 2048;

    public function authorize(): bool
    {
        return $this->user()->can('create', Recebimento::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'arquivo' => ['required', 'file', 'extensions:xml', 'max:'.self::TAMANHO_MAXIMO_KB],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'arquivo.required' => 'Escolha o arquivo XML da nota fiscal.',
            'arquivo.extensions' => 'O arquivo precisa ser o XML da nota (termina em .xml). O PDF da nota não serve.',
            'arquivo.max' => 'O arquivo passa de 2 MB. Um XML de NF-e costuma ter poucos KB; confira se é o arquivo certo.',
        ];
    }
}
