<?php

use App\Enums\Role;

$todos = [Role::Funcionario, Role::Gerente, Role::Administrador];
$gestao = [Role::Gerente, Role::Administrador];
$administracao = [Role::Administrador];

return [

    'entradas' => [
        'registrar' => $todos,
        'consultar' => $todos,
        'corrigir' => $gestao,
        'corrigir_proprios' => [Role::Funcionario],
        'excluir' => $gestao,
    ],

    'lotes' => [
        'registrar' => $todos,
        'consultar' => $todos,
        'corrigir' => $gestao,
        'corrigir_proprios' => [Role::Funcionario],
        'excluir' => $gestao,
    ],

    'saidas' => [
        'registrar' => $todos,
        'consultar' => $todos,
        'corrigir' => $gestao,
        'corrigir_proprios' => [Role::Funcionario],
        'excluir' => $gestao,
    ],

    'estoque' => [
        'consultar' => $todos,
    ],

    'rastreabilidade' => [
        'consultar' => $todos,
    ],

    'etiquetas' => [
        'imprimir' => $todos,
        'ler' => $todos,
    ],

    'inicio' => [
        'ver' => $todos,
    ],

    'custos' => [
        'ver' => $gestao,
    ],

    'painel' => [
        'ver' => $gestao,
    ],

    'relatorios' => [
        'ver' => $gestao,
    ],

    'cadastros' => [
        'consultar' => $todos,
        'gerenciar' => $gestao,
    ],

    'opcoes' => [
        'produtos' => $todos,
        'materias_primas' => $todos,
        'fornecedores' => $todos,
        'clientes' => $todos,
        'recebimentos' => $todos,
        'lotes' => $todos,
    ],

    'usuarios' => [
        'gerenciar' => $administracao,
    ],

    'auditoria' => [
        'ver' => $gestao,
    ],

    'configuracoes' => [
        'editar' => $administracao,
    ],

];
