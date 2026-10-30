<?php

$milimetros = fn (string $chave) => (float) str_replace(',', '.', (string) env($chave, '0'));

return [

    'folha' => [
        'largura_mm' => 210,
        'altura_mm' => 297,
        'colunas' => 3,
        'linhas' => 7,
        'etiqueta_largura_mm' => 63.5,
        'etiqueta_altura_mm' => 38.1,
        'margem_superior_mm' => 15.15,
        'margem_esquerda_mm' => 7.2,
        'espaco_entre_colunas_mm' => 2.5,
        'espaco_entre_linhas_mm' => 0,
    ],

    'ajuste_x_mm' => $milimetros('ETIQUETAS_AJUSTE_X_MM'),

    'ajuste_y_mm' => $milimetros('ETIQUETAS_AJUSTE_Y_MM'),

    'contorno' => (bool) env('ETIQUETAS_CONTORNO', false),

];
