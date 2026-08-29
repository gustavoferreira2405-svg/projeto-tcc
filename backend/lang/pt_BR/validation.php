<?php

/**
 * Mensagens de validacao em portugues.
 *
 * Cobre as regras efetivamente usadas pelo sistema. Chaves ausentes caem
 * automaticamente no idioma padrao (en), entao a lista pode crescer conforme
 * novas regras entrarem.
 *
 * O texto e escrito para o operador de fabrica, nao para o desenvolvedor:
 * frases curtas, sem jargao e dizendo o que fazer.
 */
return [
    'accepted' => 'O campo :attribute deve ser aceito.',
    'after' => 'A data em :attribute deve ser posterior a :date.',
    'after_or_equal' => 'A data em :attribute deve ser igual ou posterior a :date.',
    'array' => 'O campo :attribute deve ser uma lista.',
    'before' => 'A data em :attribute deve ser anterior a :date.',
    'before_or_equal' => 'A data em :attribute deve ser igual ou anterior a :date.',
    'boolean' => 'O campo :attribute deve ser sim ou não.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'date' => 'O campo :attribute não é uma data válida.',
    'date_format' => 'O campo :attribute não está no formato :format.',
    'different' => 'Os campos :attribute e :other devem ser diferentes.',
    'digits' => 'O campo :attribute deve ter :digits dígitos.',
    'distinct' => 'O campo :attribute tem um valor repetido.',
    'email' => 'Informe um e-mail válido em :attribute.',
    'exists' => 'O valor selecionado em :attribute não existe.',
    'filled' => 'O campo :attribute é obrigatório.',
    'in' => 'O valor selecionado em :attribute não é válido.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => [
        'array' => 'O campo :attribute não pode ter mais de :max itens.',
        'file' => 'O arquivo em :attribute não pode ter mais de :max kilobytes.',
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'array' => 'O campo :attribute deve ter pelo menos :min itens.',
        'file' => 'O arquivo em :attribute deve ter pelo menos :min kilobytes.',
        'numeric' => 'O campo :attribute deve ser no mínimo :min.',
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
    ],
    'not_in' => 'O valor selecionado em :attribute não é válido.',
    'numeric' => 'O campo :attribute deve ser um número.',
    'present' => 'O campo :attribute deve ser enviado.',
    'prohibited' => 'O campo :attribute não é permitido.',
    'required' => 'O campo :attribute é obrigatório.',
    'required_if' => 'O campo :attribute é obrigatório quando :other é :value.',
    'required_with' => 'O campo :attribute é obrigatório quando :values está preenchido.',
    'same' => 'Os campos :attribute e :other devem ser iguais.',
    'size' => [
        'array' => 'O campo :attribute deve conter :size itens.',
        'numeric' => 'O campo :attribute deve ser :size.',
        'string' => 'O campo :attribute deve ter :size caracteres.',
    ],
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Já existe um registro com este :attribute.',
    'url' => 'O campo :attribute deve ser um endereço válido.',

    /*
    |--------------------------------------------------------------------------
    | Mensagens especificas por campo
    |--------------------------------------------------------------------------
    */
    'custom' => [
        'password' => [
            'required' => 'Informe a senha.',
        ],
        'email' => [
            'required' => 'Informe o e-mail.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Nomes amigaveis dos campos
    |--------------------------------------------------------------------------
    | Evita mensagens como "O campo materia_prima_id e obrigatorio".
    */
    'attributes' => [
        'ativo' => 'situação',
        'codigo_lote' => 'código do lote',
        'contato' => 'contato',
        'custo_unitario' => 'custo unitário',
        'custo_unitario_referencia' => 'custo de referência',
        'data_fabricacao' => 'data de fabricação',
        'data_validade' => 'data de validade',
        'descricao' => 'descrição',
        'documento' => 'documento',
        'email' => 'e-mail',
        'fornecedor_id' => 'fornecedor',
        'lote_mp' => 'lote da matéria-prima',
        'materia_prima_id' => 'matéria-prima',
        'name' => 'nome',
        'nome' => 'nome',
        'observacoes' => 'observações',
        'password' => 'senha',
        'principal' => 'matéria-prima principal',
        'procedencia' => 'procedência',
        'produto_id' => 'produto',
        'quantidade_produzida' => 'quantidade produzida',
        'quantidade_utilizada' => 'quantidade utilizada',
        'role' => 'perfil de acesso',
        'tipo' => 'tipo de custo',
        'unidade_medida' => 'unidade de medida',
        'valor' => 'valor',
    ],
];
