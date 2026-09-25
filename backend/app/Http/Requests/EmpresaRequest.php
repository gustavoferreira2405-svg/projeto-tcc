<?php

namespace App\Http\Requests;

use App\Models\Empresa;
use App\Support\RegrasDeConta;
use Illuminate\Foundation\Http\FormRequest;

class EmpresaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $empresa = $this->user()->empresa;

        return $empresa instanceof Empresa && $this->user()->can('update', $empresa);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return RegrasDeConta::empresa('', $this->user()->empresa_id);
    }

    protected function prepareForValidation(): void
    {
        $this->replace(RegrasDeConta::normalizarEmpresa($this->all()));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return RegrasDeConta::mensagensDeEmpresa();
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return RegrasDeConta::atributosDeEmpresa();
    }
}
