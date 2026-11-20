<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\Cliente;
use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Support\Carbon;

final class CamposDaAuditoria
{
    public const FORA = [
        'id', 'empresa_id', 'created_at', 'updated_at', 'deleted_at', 'password', 'remember_token',
        '_nomes', 'materias_primas', 'itens', 'conferencia',
    ];

    public const REFERENCIAS = [
        'produto_id' => [Produto::class, 'nome', 'produto excluído'],
        'materia_prima_id' => [MateriaPrima::class, 'nome', 'matéria-prima excluída'],
        'fornecedor_id' => [Fornecedor::class, 'nome', 'fornecedor excluído'],
        'cliente_id' => [Cliente::class, 'nome', 'cliente excluído'],
        'user_id' => [User::class, 'name', 'usuário excluído'],
    ];

    private const ROTULOS = [
        'Cliente' => [
            'nome' => 'Nome', 'documento' => 'CNPJ ou CPF', 'municipio' => 'Município', 'uf' => 'UF',
            'contato' => 'Contato', 'ativo' => 'Ativo',
        ],
        'Empresa' => [
            'razao_social' => 'Razão social', 'nome_fantasia' => 'Nome fantasia', 'cnpj' => 'CNPJ',
            'inscricao_estadual' => 'Inscrição estadual', 'registro_orgao' => 'Registro sanitário',
            'registro_numero' => 'Número do registro', 'cep' => 'CEP', 'logradouro' => 'Logradouro',
            'numero' => 'Número', 'complemento' => 'Complemento', 'bairro' => 'Bairro', 'municipio' => 'Município',
            'uf' => 'UF', 'telefone' => 'Telefone', 'email' => 'E-mail da empresa',
            'responsavel_tecnico' => 'Responsável técnico', 'responsavel_registro' => 'Registro profissional',
        ],
        'Expedicao' => [
            'cliente_id' => 'Cliente', 'data_expedicao' => 'Data da expedição', 'documento_fiscal' => 'Nota fiscal',
            'observacoes' => 'Observações', 'user_id' => 'Registrado por',
        ],
        'Fornecedor' => [
            'nome' => 'Nome', 'documento' => 'CNPJ ou CPF', 'contato' => 'Contato',
        ],
        'Lote' => [
            'codigo_lote' => 'Código do lote', 'produto_id' => 'Produto', 'quantidade_produzida' => 'Quantidade produzida',
            'unidade_medida' => 'Unidade de medida', 'data_fabricacao' => 'Data de fabricação',
            'data_validade' => 'Data de validade', 'observacoes' => 'Observações', 'user_id' => 'Registrado por',
        ],
        'MateriaPrima' => [
            'nome' => 'Nome', 'unidade_medida' => 'Unidade de medida', 'custo_unitario_referencia' => 'Custo de referência',
            'estoque_minimo' => 'Estoque mínimo', 'ativo' => 'Ativa',
        ],
        'Produto' => [
            'nome' => 'Nome', 'unidade_medida' => 'Unidade de medida', 'descricao' => 'Descrição', 'ativo' => 'Ativo',
            'destaque' => 'Destacar no painel',
        ],
        'Recebimento' => [
            'codigo' => 'Código', 'materia_prima_id' => 'Matéria-prima', 'numero_lote' => 'Número do lote',
            'fornecedor_id' => 'Fornecedor', 'procedencia' => 'Procedência', 'documento_fiscal' => 'Nota fiscal',
            'chave_nfe' => 'Chave da NF-e', 'quantidade_recebida' => 'Quantidade recebida',
            'custo_unitario' => 'Preço pago por unidade', 'data_recebimento' => 'Data do recebimento',
            'data_validade' => 'Validade', 'observacoes' => 'Observações', 'user_id' => 'Registrado por',
        ],
        'User' => [
            'name' => 'Nome', 'email' => 'E-mail', 'email_verified_at' => 'E-mail confirmado em',
            'role' => 'Nível de acesso', 'ativo' => 'Ativo', 'motivo' => 'Motivo',
        ],
    ];

    private const DATAS = ['data_expedicao', 'data_fabricacao', 'data_validade', 'data_recebimento'];

    private const MOMENTOS = ['email_verified_at'];

    private const QUANTIDADES = ['quantidade_produzida', 'quantidade_recebida', 'estoque_minimo'];

    private const PRECOS_POR_UNIDADE = ['custo_unitario', 'custo_unitario_referencia'];

    /** @return list<string> */
    public static function entidades(): array
    {
        return array_keys(self::ROTULOS);
    }

    public static function fora(string $campo): bool
    {
        return in_array($campo, self::FORA, true);
    }

    public static function rotulo(string $entidade, string $campo): ?string
    {
        return self::ROTULOS[$entidade][$campo] ?? null;
    }

    public static function texto(string $campo, mixed $valor, ?string $unidade, ?string $nome): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (array_key_exists($campo, self::REFERENCIAS)) {
            return $nome ?? self::REFERENCIAS[$campo][2].' (#'.$valor.')';
        }

        return match (true) {
            is_bool($valor) => $valor ? 'sim' : 'não',
            $campo === 'role' => Role::tryFrom((string) $valor)?->rotulo() ?? (string) $valor,
            in_array($campo, self::DATAS, true) => Formato::data((string) $valor),
            in_array($campo, self::MOMENTOS, true) => Carbon::parse((string) $valor)->setTimezone(config('acesso.fuso'))->format('d/m/Y H:i'),
            in_array($campo, self::QUANTIDADES, true) => Formato::quantidade($valor, $unidade),
            in_array($campo, self::PRECOS_POR_UNIDADE, true) => Formato::dinheiroPorUnidade($valor).($unidade ? " por {$unidade}" : ''),
            is_array($valor) => implode(', ', array_map('strval', array_filter($valor, 'is_scalar'))),
            default => (string) $valor,
        };
    }
}
