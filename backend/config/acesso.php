<?php

return [

    'fuso' => 'America/Sao_Paulo',

    'correcao_prazo_dias' => (int) env('CORRECAO_PRAZO_DIAS', 0),

    'inatividade_minutos' => (int) env('SESSAO_INATIVIDADE_MINUTOS', 30),

    'entrada_parada_dias' => (int) env('INICIO_ENTRADA_PARADA_DIAS', 30),

    'login_tentativas_por_minuto' => (int) env('LOGIN_TENTATIVAS_POR_MINUTO', 5),

    'nfe_leitura_minutos' => (int) env('NFE_LEITURA_MINUTOS', 30),

    'usuarios_de_exemplo' => [
        'administrador' => [
            'nome' => env('SEED_NOME_ADMINISTRADOR', 'Ana Ribeiro'),
            'email' => env('SEED_EMAIL_ADMINISTRADOR', 'administrador@polpadovale.com.br'),
            'senha' => env('SEED_SENHA_ADMINISTRADOR'),
        ],
        'gerente' => [
            'nome' => env('SEED_NOME_GERENTE', 'Carlos Menezes'),
            'email' => env('SEED_EMAIL_GERENTE', 'gerente@polpadovale.com.br'),
            'senha' => env('SEED_SENHA_GERENTE'),
        ],
        'funcionario' => [
            'nome' => env('SEED_NOME_FUNCIONARIO', 'Joana Batista'),
            'email' => env('SEED_EMAIL_FUNCIONARIO', 'funcionario@polpadovale.com.br'),
            'senha' => env('SEED_SENHA_FUNCIONARIO'),
        ],
    ],

];
