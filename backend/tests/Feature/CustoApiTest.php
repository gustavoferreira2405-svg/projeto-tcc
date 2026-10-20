<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustoApiTest extends TestCase
{
    use RefreshDatabase;

    /** @param  array<int, array{quantidade: float, custo_unitario: float}>  $materiasPrimas */
    private function lote(
        string $codigo,
        float $produzido,
        array $materiasPrimas,
        ?Produto $produto = null,
        string $data = '2026-06-15',
    ): Lote {
        $lote = Lote::factory()->create([
            'codigo_lote' => $codigo,
            'produto_id' => ($produto ?? Produto::factory()->create())->id,
            'quantidade_produzida' => $produzido,
            'data_fabricacao' => $data,
            'unidade_medida' => 'kg',
        ]);

        foreach ($materiasPrimas as $indice => $mp) {
            LoteMateriaPrima::factory()->create([
                'lote_id' => $lote->id,
                'principal' => $indice === 0,
                'quantidade_utilizada' => $mp['quantidade'],
                'custo_unitario' => $mp['custo_unitario'],
                'custo_total' => round($mp['quantidade'] * $mp['custo_unitario'], 2),
            ]);
        }

        return $lote;
    }

    public function test_composicao_do_custo_de_um_lote(): void
    {
        $lote = $this->lote('PMA-20260615-001', 372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85],

            ['quantidade' => 373, 'custo_unitario' => 0.45],

        ]);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson("/api/custos/lote/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.custos_calculados.custo_materia_prima', '1877.85')

            ->assertJsonPath('data.custos_calculados.custo_unitario', '5.0412')

            ->assertJsonCount(2, 'data.materias_primas');
    }

    public function test_resposta_nao_traz_custos_atribuidos(): void
    {
        $lote = $this->lote('PMA-20260615-001', 100, [
            ['quantidade' => 200, 'custo_unitario' => 3.0],
        ]);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson("/api/custos/lote/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.custos_calculados.custo_materia_prima', '600.00')
            ->assertJsonPath('data.custos_calculados.custo_unitario', '6.0000');

        $calculados = $resposta->json('data.custos_calculados');

        $this->assertSame(['custo_materia_prima', 'custo_unitario'], array_keys($calculados));
        $this->assertArrayNotHasKey('outros_custos', $resposta->json('data'));
    }

    public function test_resumo_cobre_o_periodo_inteiro_e_nao_so_a_pagina(): void
    {
        $produto = Produto::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->lote(
                sprintf('PMA-2026061%d-001', $i),
                100,
                [['quantidade' => 200, 'custo_unitario' => 2.0]],

                $produto,
            );
        }

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos?por_pagina=2');

        $resposta->assertOk()

            ->assertJsonCount(2, 'data')

            ->assertJsonPath('resumo.quantidade_lotes', 5)
            ->assertJsonPath('resumo.custo_materia_prima', '2000.00')
            ->assertJsonPath('resumo.volume_produzido', '500.0000')
            ->assertJsonPath('resumo.custo_unitario_medio', '4.0000');
    }

    public function test_custo_unitario_medio_e_ponderado_pela_producao(): void
    {
        $produto = Produto::factory()->create();

        $this->lote('PMA-20260601-001', 1000, [
            ['quantidade' => 1000, 'custo_unitario' => 2.0],
        ], $produto);

        $this->lote('PMA-20260602-001', 10, [
            ['quantidade' => 10, 'custo_unitario' => 10.0],
        ], $produto);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos');

        $resposta->assertOk()
            ->assertJsonPath('resumo.custo_materia_prima', '2100.00')
            ->assertJsonPath('resumo.custo_unitario_medio', '2.0792');

        $this->assertNotSame('6.0000', $resposta->json('resumo.custo_unitario_medio'));
    }

    public function test_comparativo_agrupa_por_produto(): void
    {
        $manga = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        $goiaba = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);

        $this->lote('PMA-20260601-001', 100, [['quantidade' => 160, 'custo_unitario' => 5.0]], $manga);
        $this->lote('PMA-20260602-001', 100, [['quantidade' => 160, 'custo_unitario' => 5.0]], $manga);
        $this->lote('PGO-20260601-001', 200, [['quantidade' => 300, 'custo_unitario' => 2.0]], $goiaba);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos');

        $resposta->assertOk()->assertJsonCount(2, 'por_produto');

        $porProduto = collect($resposta->json('por_produto'))->keyBy('produto');

        $this->assertSame('3.0000', $porProduto['Polpa de Goiaba']['custo_unitario_medio']);
        $this->assertSame(1, $porProduto['Polpa de Goiaba']['quantidade_lotes']);

        $this->assertSame('8.0000', $porProduto['Polpa de Manga']['custo_unitario_medio']);
        $this->assertSame(2, $porProduto['Polpa de Manga']['quantidade_lotes']);
    }

    public function test_filtra_por_periodo_e_por_produto(): void
    {
        $manga = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        $goiaba = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);

        $this->lote('PMA-20260115-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]], $manga, '2026-01-15');
        $this->lote('PMA-20260715-001', 100, [['quantidade' => 200, 'custo_unitario' => 3.0]], $manga, '2026-07-15');
        $this->lote('PGO-20260715-001', 100, [['quantidade' => 200, 'custo_unitario' => 1.0]], $goiaba, '2026-07-15');

        $gestor = User::factory()->gerente()->create();

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/custos?data_inicio=2026-07-01')
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 2)
            ->assertJsonPath('resumo.custo_materia_prima', '800.00');

        $this->actingAs($gestor, 'sanctum')
            ->getJson("/api/custos?produto_id={$manga->id}")
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 2)
            ->assertJsonPath('resumo.custo_materia_prima', '1000.00')
            ->assertJsonCount(1, 'por_produto');
    }

    public function test_periodo_invertido_e_rejeitado(): void
    {
        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos?data_inicio=2026-07-01&data_fim=2026-06-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fim');
    }

    public function test_lotes_excluidos_ficam_fora_dos_custos(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260601-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]], $produto);
        $this->lote('PMA-20260602-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]], $produto)->delete();

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos')
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 1)
            ->assertJsonPath('resumo.custo_materia_prima', '400.00')
            ->assertJsonCount(1, 'data');
    }

    public function test_periodo_sem_lotes_nao_divide_por_zero(): void
    {
        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos?data_inicio=2030-01-01')
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 0)
            ->assertJsonPath('resumo.custo_materia_prima', '0.00')
            ->assertJsonPath('resumo.custo_unitario_medio', null)
            ->assertJsonCount(0, 'data');
    }

    public function test_linha_traz_o_custo_de_materia_prima_por_unidade(): void
    {
        $this->lote('PMA-20260601-001', 100, [
            ['quantidade' => 100, 'custo_unitario' => 9.0],

        ]);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/custos')
            ->assertOk()
            ->assertJsonPath('data.0.custo_materia_prima', '900.00')

            ->assertJsonPath('data.0.custo_unitario', '9.0000');
    }

    public function test_custos_exigem_autenticacao(): void
    {
        $this->getJson('/api/custos')->assertUnauthorized();
    }

    public function test_funcionario_nao_consulta_custos(): void
    {
        $lote = $this->lote('PMA-20260601-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]]);
        $funcionario = User::factory()->funcionario()->create();

        $this->actingAs($funcionario, 'sanctum')
            ->getJson('/api/custos')
            ->assertForbidden()
            ->assertJsonPath('message', 'Você não tem permissão para esta ação.');

        $this->actingAs($funcionario, 'sanctum')
            ->getJson("/api/custos/lote/{$lote->id}")
            ->assertForbidden();
    }

    public function test_nao_existe_lancamento_de_custo(): void
    {
        $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->postJson('/api/custos', ['valor' => 100])
            ->assertStatus(405);
    }
}
