<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\LoteCusto;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustoApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Monta um lote com custo conhecido.
     *
     * @param  array<int, array{quantidade: float, custo_unitario: float}>  $materiasPrimas
     * @param  array<int, array{tipo: string, valor: float}>  $outrosCustos
     */
    private function lote(
        string $codigo,
        float $produzido,
        array $materiasPrimas,
        array $outrosCustos = [],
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

        foreach ($outrosCustos as $custo) {
            LoteCusto::factory()->create([
                'lote_id' => $lote->id,
                'tipo' => $custo['tipo'],
                'valor' => $custo['valor'],
            ]);
        }

        return $lote;
    }

    // ============================================== Custo de um lote

    public function test_composicao_do_custo_de_um_lote(): void
    {
        $lote = $this->lote('PMA-20260615-001', 372.5, [
            ['quantidade' => 600, 'custo_unitario' => 2.85],   // 1710,00
            ['quantidade' => 373, 'custo_unitario' => 0.45],   //  167,85
        ], [
            ['tipo' => 'mao_de_obra', 'valor' => 130.00],
            ['tipo' => 'indireto', 'valor' => 45.50],
        ]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson("/api/custos/lote/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.custos_calculados.custo_materia_prima', '1877.85')
            ->assertJsonPath('data.custos_calculados.custo_por_tipo.mao_de_obra', '130.00')
            ->assertJsonPath('data.custos_calculados.custo_por_tipo.outro', '0.00')
            ->assertJsonPath('data.custos_calculados.custo_outros', '175.50')
            ->assertJsonPath('data.custos_calculados.custo_total', '2053.35')
            ->assertJsonPath('data.custos_calculados.custo_unitario', '5.5123')
            // A origem de cada real: as linhas que somam o custo de MP
            ->assertJsonCount(2, 'data.materias_primas')
            ->assertJsonCount(2, 'data.outros_custos');
    }

    public function test_lote_sem_outros_custos_tem_custo_igual_ao_da_materia_prima(): void
    {
        $lote = $this->lote('PMA-20260615-001', 100, [
            ['quantidade' => 200, 'custo_unitario' => 3.0],
        ]);

        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->getJson("/api/custos/lote/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.custos_calculados.custo_outros', '0.00')
            ->assertJsonPath('data.custos_calculados.custo_total', '600.00')
            ->assertJsonPath('data.custos_calculados.custo_unitario', '6.0000');
    }

    // ============================================== Comparativo

    public function test_resumo_cobre_o_periodo_inteiro_e_nao_so_a_pagina(): void
    {
        $produto = Produto::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->lote(
                sprintf('PMA-2026061%d-001', $i),
                100,
                [['quantidade' => 200, 'custo_unitario' => 2.0]], // 400,00 por lote
                [],
                $produto,
            );
        }

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos?por_pagina=2');

        $resposta->assertOk()
            // A pagina traz 2 lotes...
            ->assertJsonCount(2, 'data')
            // ...mas o resumo soma os 5
            ->assertJsonPath('resumo.quantidade_lotes', 5)
            ->assertJsonPath('resumo.custo_total', '2000.00')
            ->assertJsonPath('resumo.volume_produzido', '500.0000')
            ->assertJsonPath('resumo.custo_unitario_medio', '4.0000');
    }

    /**
     * O custo unitario medio e ponderado pela producao. Media simples dos
     * custos unitarios daria (2,00 + 10,00) / 2 = 6,00, tratando um lote de
     * 1000 kg como equivalente a um de 10 kg.
     */
    public function test_custo_unitario_medio_e_ponderado_pela_producao(): void
    {
        $produto = Produto::factory()->create();

        // Lote grande e barato: 1000 kg a R$ 2,00/kg
        $this->lote('PMA-20260601-001', 1000, [
            ['quantidade' => 1000, 'custo_unitario' => 2.0],
        ], [], $produto);

        // Lote pequeno e caro: 10 kg a R$ 10,00/kg
        $this->lote('PMA-20260602-001', 10, [
            ['quantidade' => 10, 'custo_unitario' => 10.0],
        ], [], $produto);

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos');

        // (2000 + 100) / 1010 = 2,0792 — e nao 6,00
        $resposta->assertOk()
            ->assertJsonPath('resumo.custo_total', '2100.00')
            ->assertJsonPath('resumo.custo_unitario_medio', '2.0792');

        $this->assertNotSame('6.0000', $resposta->json('resumo.custo_unitario_medio'));
    }

    public function test_comparativo_agrupa_por_produto(): void
    {
        $manga = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        $goiaba = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);

        $this->lote('PMA-20260601-001', 100, [['quantidade' => 160, 'custo_unitario' => 5.0]], [], $manga);
        $this->lote('PMA-20260602-001', 100, [['quantidade' => 160, 'custo_unitario' => 5.0]], [], $manga);
        $this->lote('PGO-20260601-001', 200, [['quantidade' => 300, 'custo_unitario' => 2.0]], [], $goiaba);

        $resposta = $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos');

        $resposta->assertOk()->assertJsonCount(2, 'por_produto');

        $porProduto = collect($resposta->json('por_produto'))->keyBy('produto');

        // Goiaba: 600 / 200 = 3,00 por kg
        $this->assertSame('3.0000', $porProduto['Polpa de Goiaba']['custo_unitario_medio']);
        $this->assertSame(1, $porProduto['Polpa de Goiaba']['quantidade_lotes']);
        // Manga: 1600 / 200 = 8,00 por kg
        $this->assertSame('8.0000', $porProduto['Polpa de Manga']['custo_unitario_medio']);
        $this->assertSame(2, $porProduto['Polpa de Manga']['quantidade_lotes']);
    }

    public function test_filtra_por_periodo_e_por_produto(): void
    {
        $manga = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        $goiaba = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);

        $this->lote('PMA-20260115-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]], [], $manga, '2026-01-15');
        $this->lote('PMA-20260715-001', 100, [['quantidade' => 200, 'custo_unitario' => 3.0]], [], $manga, '2026-07-15');
        $this->lote('PGO-20260715-001', 100, [['quantidade' => 200, 'custo_unitario' => 1.0]], [], $goiaba, '2026-07-15');

        $gestor = User::factory()->gestor()->create();

        $this->actingAs($gestor, 'sanctum')
            ->getJson('/api/custos?data_inicio=2026-07-01')
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 2)
            ->assertJsonPath('resumo.custo_total', '800.00');

        $this->actingAs($gestor, 'sanctum')
            ->getJson("/api/custos?produto_id={$manga->id}")
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 2)
            ->assertJsonPath('resumo.custo_total', '1000.00')
            ->assertJsonCount(1, 'por_produto');
    }

    public function test_periodo_invertido_e_rejeitado(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos?data_inicio=2026-07-01&data_fim=2026-06-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fim');
    }

    public function test_lotes_excluidos_ficam_fora_dos_custos(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260601-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]], [], $produto);
        $this->lote('PMA-20260602-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]], [], $produto)->delete();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos')
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 1)
            ->assertJsonPath('resumo.custo_total', '400.00')
            ->assertJsonCount(1, 'data');
    }

    public function test_periodo_sem_lotes_nao_divide_por_zero(): void
    {
        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos?data_inicio=2030-01-01')
            ->assertOk()
            ->assertJsonPath('resumo.quantidade_lotes', 0)
            ->assertJsonPath('resumo.custo_total', '0.00')
            ->assertJsonPath('resumo.custo_unitario_medio', null)
            ->assertJsonCount(0, 'data');
    }

    /**
     * Mostra onde o gestor deve mexer para reduzir o custo. Em polpa de fruta
     * a materia-prima costuma passar de 85% do total.
     */
    public function test_linha_traz_a_participacao_da_materia_prima(): void
    {
        $this->lote('PMA-20260601-001', 100, [
            ['quantidade' => 100, 'custo_unitario' => 9.0],  // 900,00
        ], [
            ['tipo' => 'mao_de_obra', 'valor' => 100.00],    // 100,00
        ]);

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/custos')
            ->assertOk()
            ->assertJsonPath('data.0.participacao_materia_prima_pct', '90.00');
    }

    // ============================================== Acesso e escrita

    public function test_custos_exigem_autenticacao(): void
    {
        $this->getJson('/api/custos')->assertUnauthorized();
    }

    public function test_operador_pode_consultar_custos(): void
    {
        $this->lote('PMA-20260601-001', 100, [['quantidade' => 200, 'custo_unitario' => 2.0]]);

        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->getJson('/api/custos')
            ->assertOk();
    }

    /**
     * O modulo nao lanca custo. Uma tela de lancamento separada quebraria a
     * regra de entrada unica: o custo vem do registro do lote.
     */
    public function test_nao_existe_lancamento_de_custo(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/custos', ['valor' => 100])
            ->assertStatus(405);
    }
}
