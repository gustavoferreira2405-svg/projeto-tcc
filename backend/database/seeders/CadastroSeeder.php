<?php

namespace Database\Seeders;

use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Produto;
use Illuminate\Database\Seeder;

class CadastroSeeder extends Seeder
{
    public function run(): void
    {
        $produtos = [
            ['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg', 'descricao' => 'Polpa integral congelada, sem adicao de acucar.'],
            ['nome' => 'Polpa de Acerola', 'unidade_medida' => 'kg', 'descricao' => 'Polpa integral congelada, alto teor de vitamina C.'],
            ['nome' => 'Polpa de Goiaba', 'unidade_medida' => 'kg', 'descricao' => 'Polpa integral congelada, goiaba vermelha.'],
            ['nome' => 'Polpa de Caju', 'unidade_medida' => 'kg', 'descricao' => 'Polpa integral congelada de caju.'],
        ];

        foreach ($produtos as $produto) {
            Produto::updateOrCreate(['nome' => $produto['nome']], $produto + ['ativo' => true]);
        }

        // estoque_minimo so nas materias-primas DURAVEIS. Fruta in natura e
        // comprada por demanda e processada em poucos dias — um "minimo" de
        // fruta fresca dispararia alerta o tempo todo sem significar nada.
        $materiasPrimas = [
            ['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg', 'custo_unitario_referencia' => 2.8000],
            ['nome' => 'Acerola in natura', 'unidade_medida' => 'kg', 'custo_unitario_referencia' => 3.5000],
            ['nome' => 'Goiaba in natura', 'unidade_medida' => 'kg', 'custo_unitario_referencia' => 2.2000],
            ['nome' => 'Caju in natura', 'unidade_medida' => 'kg', 'custo_unitario_referencia' => 2.6000],
            ['nome' => 'Acido citrico', 'unidade_medida' => 'kg', 'custo_unitario_referencia' => 18.0000, 'estoque_minimo' => 5.0000],
            ['nome' => 'Embalagem plastica 1kg', 'unidade_medida' => 'un', 'custo_unitario_referencia' => 0.4500, 'estoque_minimo' => 2000.0000],
        ];

        foreach ($materiasPrimas as $mp) {
            MateriaPrima::updateOrCreate(['nome' => $mp['nome']], $mp + ['ativo' => true]);
        }

        $fornecedores = [
            ['nome' => 'Sitio Boa Esperanca', 'documento' => '12.345.678/0001-90', 'contato' => '(86) 99912-3344'],
            ['nome' => 'Fazenda Santa Rita', 'documento' => '23.456.789/0001-01', 'contato' => '(86) 99988-7766'],
            ['nome' => 'Cooperativa dos Fruticultores do Vale', 'documento' => '34.567.890/0001-12', 'contato' => 'contato@coopvale.com.br'],
            ['nome' => 'Distribuidora Insumos Norte', 'documento' => '45.678.901/0001-23', 'contato' => '(86) 3222-4455'],
        ];

        foreach ($fornecedores as $fornecedor) {
            Fornecedor::updateOrCreate(['nome' => $fornecedor['nome']], $fornecedor);
        }
    }
}
