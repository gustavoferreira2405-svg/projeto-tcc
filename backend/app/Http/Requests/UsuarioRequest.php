<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use App\Support\Limites;
use App\Support\RegrasDeConta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $alvo = $this->alvo();

        return $alvo
            ? $this->user()->can('update', $alvo)
            : $this->user()->can('create', User::class);
    }

    private function alvo(): ?User
    {
        $alvo = $this->route('usuario');

        return $alvo instanceof User ? $alvo : null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $alvo = $this->alvo();

        return [
            'name' => ['required', 'string', 'max:'.Limites::NOME_MAXIMO],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($alvo),
            ],

            'password' => RegrasDeConta::senhaNova(obrigatoria: $alvo === null),
            'role' => ['required', Rule::enum(Role::class)],
            'ativo' => ['boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->protegerOProprioAcesso($validator);
            $this->manterAoMenosUmAdministrador($validator);
        });
    }

    private function protegerOProprioAcesso(Validator $validator): void
    {
        $alvo = $this->alvo();

        if (! $alvo || $this->user()->isNot($alvo)) {
            return;
        }

        if ($this->input('role') !== $alvo->role->value) {
            $validator->errors()->add('role', 'Você não pode mudar o próprio nível de acesso.');
        }

        if ($this->has('ativo') && ! $this->boolean('ativo')) {
            $validator->errors()->add('ativo', 'Você não pode desativar a si mesmo.');
        }
    }

    private function manterAoMenosUmAdministrador(Validator $validator): void
    {
        $alvo = $this->alvo();

        if (! $alvo || ! $alvo->ehAdministrador() || ! $alvo->ativo) {
            return;
        }

        $deixaDeSerAdministrador = $this->input('role') !== Role::Administrador->value;
        $seraDesativado = $this->has('ativo') && ! $this->boolean('ativo');

        if (! $deixaDeSerAdministrador && ! $seraDesativado) {
            return;
        }

        $outrosAdministradores = User::where('empresa_id', $alvo->empresa_id)
            ->where('role', Role::Administrador)
            ->where('ativo', true)
            ->whereKeyNot($alvo->getKey())
            ->count();

        if ($outrosAdministradores === 0) {
            $validator->errors()->add(
                'role',
                'Este é o último administrador ativo. Promova outro usuário antes de alterar este.',
            );
        }
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }

        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'Já existe um usuário com este e-mail.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.regex' => 'A senha precisa ter letras e números.',
            'password.confirmed' => 'A confirmação da senha não confere.',
            'role.required' => 'Escolha o nível de acesso.',
            'role.enum' => 'Escolha um nível de acesso da lista.',
        ];
    }
}
