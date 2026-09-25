<?php

namespace App\Support;

use App\Enums\OrgaoDeRegistro;
use App\Rules\CnpjValido;
use Illuminate\Validation\Rule;

final class RegrasDeConta
{
    public const UFS = [
        'AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA',
        'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO',
    ];

    public const SENHA_MINIMA = 8;

    /** @return array<string, mixed> */
    public static function empresa(string $prefixo = '', ?int $ignorarEmpresaId = null): array
    {
        $p = $prefixo === '' ? '' : $prefixo.'.';

        return [
            $p.'razao_social' => ['required', 'string', 'max:150'],
            $p.'nome_fantasia' => ['nullable', 'string', 'max:150'],
            $p.'cnpj' => [
                'required',
                'string',
                new CnpjValido,
                Rule::unique('empresas', 'cnpj')->ignore($ignorarEmpresaId),
            ],
            $p.'inscricao_estadual' => ['nullable', 'string', 'max:20'],
            $p.'registro_orgao' => ['nullable', Rule::in(OrgaoDeRegistro::valores())],
            $p.'registro_numero' => ['nullable', 'required_with:'.$p.'registro_orgao', 'string', 'max:40'],
            $p.'cep' => ['required', 'string', 'regex:/^\d{8}$/'],
            $p.'logradouro' => ['required', 'string', 'max:150'],
            $p.'numero' => ['required', 'string', 'max:20'],
            $p.'complemento' => ['nullable', 'string', 'max:80'],
            $p.'bairro' => ['required', 'string', 'max:80'],
            $p.'municipio' => ['required', 'string', 'max:80'],
            $p.'uf' => ['required', Rule::in(self::UFS)],
            $p.'telefone' => ['nullable', 'string', 'max:20'],
            $p.'email' => ['nullable', 'email', 'max:255'],
            $p.'responsavel_tecnico' => ['nullable', 'string', 'max:150'],
            $p.'responsavel_registro' => ['nullable', 'string', 'max:40'],
        ];
    }

    /** @return array<int, string> */
    public static function senhaNova(bool $obrigatoria = true): array
    {
        return [
            $obrigatoria ? 'required' : 'nullable',
            'string',
            'min:'.self::SENHA_MINIMA,
            'max:255',
            'regex:/[A-Za-zÀ-ÿ]/',
            'regex:/\d/',
            'confirmed',
        ];
    }

    /** @return array<string, string> */
    public static function mensagensDeSenha(string $campo = 'password'): array
    {
        return [
            $campo.'.required' => 'Informe a senha.',
            $campo.'.min' => 'A senha deve ter pelo menos '.self::SENHA_MINIMA.' caracteres.',
            $campo.'.regex' => 'A senha precisa ter letras e números.',
            $campo.'.confirmed' => 'A confirmação da senha não confere.',
        ];
    }

    /** @return array<string, string> */
    public static function mensagensDeEmpresa(string $prefixo = ''): array
    {
        $p = $prefixo === '' ? '' : $prefixo.'.';

        return [
            $p.'cnpj.unique' => 'Já existe uma conta para este CNPJ. Se a empresa é sua, peça acesso ao administrador dela.',
            $p.'cep.regex' => 'Informe o CEP com 8 dígitos.',
            $p.'uf.in' => 'Escolha a UF da lista.',
            $p.'registro_orgao.in' => 'Escolha o órgão de registro da lista.',
            $p.'registro_numero.required_with' => 'Informe o número do registro no órgão escolhido.',
        ];
    }

    /** @return array<string, string> */
    public static function atributosDeEmpresa(string $prefixo = ''): array
    {
        $p = $prefixo === '' ? '' : $prefixo.'.';

        return [
            $p.'razao_social' => 'razão social',
            $p.'nome_fantasia' => 'nome fantasia',
            $p.'cnpj' => 'CNPJ',
            $p.'inscricao_estadual' => 'inscrição estadual',
            $p.'registro_orgao' => 'órgão de registro',
            $p.'registro_numero' => 'número do registro',
            $p.'cep' => 'CEP',
            $p.'logradouro' => 'logradouro',
            $p.'numero' => 'número',
            $p.'complemento' => 'complemento',
            $p.'bairro' => 'bairro',
            $p.'municipio' => 'município',
            $p.'uf' => 'UF',
            $p.'telefone' => 'telefone',
            $p.'email' => 'e-mail da empresa',
            $p.'responsavel_tecnico' => 'responsável técnico',
            $p.'responsavel_registro' => 'registro do responsável técnico',
        ];
    }

    /**
     * @param  array<string, mixed>  $empresa
     * @return array<string, mixed>
     */
    public static function normalizarEmpresa(array $empresa): array
    {
        foreach ($empresa as $campo => $valor) {
            if (is_string($valor)) {
                $empresa[$campo] = trim($valor) === '' ? null : trim($valor);
            }
        }

        if (isset($empresa['cnpj'])) {
            $empresa['cnpj'] = Cnpj::limpar($empresa['cnpj']);
        }

        if (isset($empresa['cep'])) {
            $empresa['cep'] = preg_replace('/\D/', '', (string) $empresa['cep']);
        }

        if (isset($empresa['uf'])) {
            $empresa['uf'] = strtoupper((string) $empresa['uf']);
        }

        return $empresa;
    }
}
