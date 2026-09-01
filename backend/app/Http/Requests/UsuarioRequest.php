<?php

namespace App\Http\Requests;

use App\Enums\PerfilUsuario;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $alvo = $this->route('usuario');

        return $alvo instanceof User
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
            // Na edicao a senha e opcional: quem so troca o perfil nao precisa
            // redefinir a senha do colega.
            'password' => [
                $alvo ? 'nullable' : 'required',
                'string',
                'min:8',
                'max:255',
                'confirmed',
            ],
            'role' => ['required', Rule::in(PerfilUsuario::valores())],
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

    /**
     * O administrador nao pode se rebaixar nem se inativar: perderia o acesso
     * na requisicao seguinte, e nao teria como desfazer.
     */
    private function protegerOProprioAcesso(Validator $validator): void
    {
        $alvo = $this->alvo();

        if (! $alvo || $this->user()->isNot($alvo)) {
            return;
        }

        if ($this->input('role') !== PerfilUsuario::Admin->value) {
            $validator->errors()->add(
                'role',
                'Você não pode mudar o próprio perfil de administrador — perderia o acesso a esta tela.',
            );
        }

        if ($this->has('ativo') && ! $this->boolean('ativo')) {
            $validator->errors()->add('ativo', 'Você não pode inativar a si mesmo.');
        }
    }

    /**
     * Sempre precisa sobrar um administrador ativo. Sem isso, ninguem mais
     * conseguiria criar usuarios nem reativar ninguem — o sistema ficaria
     * trancado sem acesso ao banco.
     */
    private function manterAoMenosUmAdministrador(Validator $validator): void
    {
        $alvo = $this->alvo();

        if (! $alvo || ! $alvo->ehAdmin() || ! $alvo->ativo) {
            return;
        }

        $deixaDeSerAdmin = $this->input('role') !== PerfilUsuario::Admin->value;
        $seraInativado = $this->has('ativo') && ! $this->boolean('ativo');

        if (! $deixaDeSerAdmin && ! $seraInativado) {
            return;
        }

        $outrosAdmins = User::where('role', PerfilUsuario::Admin)
            ->where('ativo', true)
            ->whereKeyNot($alvo->getKey())
            ->count();

        if ($outrosAdmins === 0) {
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
            'password.confirmed' => 'A confirmação da senha não confere.',
            'role.in' => 'Escolha um perfil de acesso da lista.',
        ];
    }
}
