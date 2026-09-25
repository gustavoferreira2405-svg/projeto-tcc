<?php

namespace App\Http\Requests;

use App\Support\Limites;
use App\Support\RegrasDeConta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'empresa' => ['required', 'array'],
            ...RegrasDeConta::empresa('empresa'),

            'usuario' => ['required', 'array'],
            'usuario.nome' => ['required', 'string', 'max:'.Limites::NOME_MAXIMO],
            'usuario.email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'usuario.password' => RegrasDeConta::senhaNova(),
        ];
    }

    protected function prepareForValidation(): void
    {
        $empresa = $this->input('empresa');
        $usuario = $this->input('usuario');

        if (is_array($empresa)) {
            $this->merge(['empresa' => RegrasDeConta::normalizarEmpresa($empresa)]);
        }

        if (is_array($usuario)) {
            $usuario['nome'] = trim((string) ($usuario['nome'] ?? ''));
            $usuario['email'] = mb_strtolower(trim((string) ($usuario['email'] ?? '')));
            $this->merge(['usuario' => $usuario]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...RegrasDeConta::mensagensDeEmpresa('empresa'),
            ...RegrasDeConta::mensagensDeSenha('usuario.password'),
            'usuario.email.unique' => 'Este e-mail já está em uso. Se a conta é sua, entre ou redefina a senha.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            ...RegrasDeConta::atributosDeEmpresa('empresa'),
            'usuario.nome' => 'seu nome',
            'usuario.email' => 'e-mail de acesso',
            'usuario.password' => 'senha',
        ];
    }
}
