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

    'usuarios' => [
        'gerenciar' => $administracao,
    ],

    'auditoria' => [
        'ver' => $administracao,
    ],

    'configuracoes' => [
        'editar' => $administracao,
    ],

];
