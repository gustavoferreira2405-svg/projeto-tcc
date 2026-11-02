<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PainelApiTest extends TestCase
{
    use RefreshDatabase;

    private function lote(
        string $codigo,
        float $produzido,
        float $mpPrincipal,
        float $custoUnitarioMp = 2.0,
        ?Produto $produto = null,
        string $data = '2026-06-15',
        float $mpSecundaria = 0,
    ): Lote {
        $lote = Lote::factory()->create([
            'codigo_lote' => $codigo,
            'produto_id' => ($produto ?? Produto::factory()->create())->id,
            'quantidade_produzida' => $produzido,
            'data_fabricacao' => $data,
            'unidade_medida' => 'kg',
        ]);

        LoteMateriaPrima::factory()->create([
            'lote_id' => $lote->id,
            'principal' => true,
            'quantidade_utilizada' => $mpPrincipal,
            'custo_unitario' => $custoUnitarioMp,
            'custo_total' => round($mpPrincipal * $custoUnitarioMp, 2),
        ]);

        if ($mpSecundaria > 0) {
            LoteMateriaPrima::factory()->secundaria()->create([
                'lote_id' => $lote->id,
                'quantidade_utilizada' => $mpSecundaria,
                'custo_unitario' => 1.0,
                'custo_total' => round($mpSecundaria, 2),
            ]);
        }

        return $lote;
    }

    public function test_os_seis_indicadores_do_periodo(): void
    {
        $produto = Produto::factory()->create();

        $this->lote('PMA-20260601-001', 300, 500, 2.0, $produto, '2026-06-01', 100);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores');

        $resposta->assertOk()

            ->assertJsonPath('data.volume_produzido', '300.0000')

            ->assertJsonPath('data.consumo_materia_prima', '600.0000')

            ->assertJsonPath('data.rendimento_pct', '60.00')

            ->assertJsonPath('data.desperdicio_pct', '40.00')

            ->assertJsonPath('data.custo_materia_prima', '1100.00')

            ->assertJsonPath('data.custo_unitario_medio', '3.6667');
    }

    public function test_rendimento_agregado_usa_apenas_a_materia_prima_principal(): void
    {
        $this->lote('PMA-20260601-001', 300, 500, 2.0, null, '2026-06-01', 100);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores')
            ->assertOk()
            ->assertJsonPath('data.materia_prima_principal', '500.0000')
            ->assertJsonPath('data.consumo_materia_prima', '600.0000')
            ->assertJsonPath('data.rendimento_pct', '60.00');
    }

    public function test_rendimento_agregado_soma_a_materia_prima_principal_de_varios_recebimentos(): void
    {
        $lote = $this->lote('PMA-20260601-001', 93, 100, 2.0, null, '2026-06-01', 93);
        $outroRecebimento = Recebimento::factory()->create([
            'materia_prima_id' => $lote->materiasPrimas()->where('principal', true)->value('materia_prima_id'),
        ]);
        LoteMateriaPrima::factory()->secundaria()->doRecebimento($outroRecebimento)->create([
            'lote_id' => $lote->id,
            'quantidade_utilizada' => 50,
            'custo_unitario' => 2.0,
            'custo_total' => 100,
        ]);
        $gerente = User::factory()->gerente()->create();

        $this->actingAs($gerente, 'sanctum')->getJson('/api/indicadores')
            ->assertOk()
            ->assertJsonPath('data.materia_prima_principal', '150.0000')
            ->assertJsonPath('data.consumo_materia_prima', '243.0000')
            ->assertJsonPath('data.rendimento_pct', '62.00')
            ->assertJsonPath('data.desperdicio_pct', '38.00');

        $this->actingAs($gerente, 'sanctum')->getJson('/api/indicadores/series?agrupar_por=mes')
            ->assertOk()
            ->assertJsonPath('data.0.rendimento_pct', '62.00');

        $this->actingAs($gerente, 'sanctum')->getJson('/api/relatorios/producao')
            ->assertOk()
            ->assertJsonPath('data.0.materia_prima_principal', '150.0000')
            ->assertJsonPath('data.0.rendimento_pct', '62.00');

        $this->actingAs($gerente, 'sanctum')->getJson("/api/lotes/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.indicadores.rendimento_pct', '62.00');
    }

    public function test_avisa_quando_o_recorte_mistura_unidades(): void
    {
        $emQuilos = Produto::factory()->create(['unidade_medida' => 'kg']);
        $emLitros = Produto::factory()->create(['unidade_medida' => 'L']);

        $this->lote('PMA-20260601-001', 300, 500, 2.0, $emQuilos);
        $lote = $this->lote('SUC-20260601-001', 200, 400, 2.0, $emLitros);
        $lote->update(['unidade_medida' => 'L']);

        $gestor = User::factory()->gerente()->create();

        $this->actingAs($gestor, 'sanctum')->getJson('/api/indicadores')
            ->assertOk()
            ->assertJsonPath('data.unidades_distintas', 2)
            ->assertJsonPath('data.unidade_medida', null);

        $this->actingAs($gestor, 'sanctum')->getJson("/api/indicadores?produto_id={$emQuilos->id}")
            ->assertOk()
            ->assertJsonPath('data.unidades_distintas', 1)
            ->assertJsonPath('data.unidade_medida', 'kg');
    }

    public function test_periodo_sem_lotes_devolve_zeros_sem_dividir_por_zero(): void
    {
        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores?data_inicio=2030-01-01')
            ->assertOk()
            ->assertJsonPath('data.quantidade_lotes', 0)
            ->assertJsonPath('data.volume_produzido', '0.0000')
            ->assertJsonPath('data.rendimento_pct', null)
            ->assertJsonPath('data.desperdicio_pct', null)
            ->assertJsonPath('data.custo_unitario_medio', null);
    }

    public function test_painel_e_custos_concordam_sobre_o_mesmo_periodo(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260601-001', 300, 500, 2.0, $produto, '2026-06-01');
        $this->lote('PMA-20260715-001', 200, 400, 3.0, $produto, '2026-07-15');

        $gestor = User::factory()->gerente()->create();
        $consulta = '?data_inicio=2026-06-01&data_fim=2026-06-30';

        $painel = $this->actingAs($gestor, 'sanctum')->getJson("/api/indicadores{$consulta}");
        $custos = $this->actingAs($gestor, 'sanctum')->getJson("/api/custos{$consulta}");

        $this->assertSame(
            $painel->json('data.custo_materia_prima'),
            $custos->json('resumo.custo_materia_prima'),
        );
        $this->assertSame(
            $painel->json('data.custo_unitario_medio'),
            $custos->json('resumo.custo_unitario_medio'),
        );
    }

    public function test_serie_agrupa_por_mes(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260615-001', 100, 200, 2.0, $produto, '2026-06-15');
        $this->lote('PMA-20260620-001', 100, 200, 2.0, $produto, '2026-06-20');
        $this->lote('PMA-20260715-001', 300, 500, 2.0, $produto, '2026-07-15');

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores/series?agrupar_por=mes');

        $resposta->assertOk()
            ->assertJsonPath('agrupar_por', 'mes')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.periodo', '2026-06-01')
            ->assertJsonPath('data.0.quantidade_lotes', 2)
            ->assertJsonPath('data.0.volume_produzido', '200.0000')

            ->assertJsonPath('data.0.rendimento_pct', '50.00')
            ->assertJsonPath('data.1.periodo', '2026-07-01')
            ->assertJsonPath('data.1.quantidade_lotes', 1)

            ->assertJsonPath('data.1.rendimento_pct', '60.00');
    }

    public function test_serie_agrupa_por_dia(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260615-001', 100, 200, 2.0, $produto, '2026-06-15');
        $this->lote('PMA-20260620-001', 100, 200, 2.0, $produto, '2026-06-20');

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores/series?agrupar_por=dia')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.periodo', '2026-06-15');
    }

    public function test_agrupamento_invalido_e_rejeitado(): void
    {
        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores/series?agrupar_por=trimestre')
            ->assertStatus(422)
            ->assertJsonValidationErrors('agrupar_por');
    }

    public function test_comparativo_por_produto(): void
    {
        $manga = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        $goiaba = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);

        $this->lote('PMA-20260601-001', 300, 500, 2.0, $manga);
        $this->lote('PGO-20260601-001', 340, 500, 2.0, $goiaba);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores/comparativo?agrupar_por=produto');

        $resposta->assertOk()->assertJsonCount(2, 'data');

        $porProduto = collect($resposta->json('data'))->keyBy('rotulo');
        $this->assertSame('60.00', $porProduto['Polpa de Manga']['rendimento_pct']);
        $this->assertSame('68.00', $porProduto['Polpa de Goiaba']['rendimento_pct']);
    }

    public function test_comparativo_por_lote(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260601-001', 300, 500, 2.0, $produto);
        $this->lote('PMA-20260602-001', 100, 200, 2.0, $produto);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores/comparativo?agrupar_por=lote');

        $resposta->assertOk()
            ->assertJsonCount(2, 'data')

            ->assertJsonPath('data.0.rotulo', 'PMA-20260601-001')
            ->assertJsonPath('data.0.volume_produzido', '300.0000');
    }

    public function test_comparativo_por_materia_prima_nao_inventa_rendimento(): void
    {
        $materiaPrima = MateriaPrima::factory()->create(['nome' => 'Manga Tommy in natura']);
        $lote = $this->lote('PMA-20260601-001', 300, 500);
        $lote->materiasPrimas()->update(['materia_prima_id' => $materiaPrima->id]);

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores/comparativo?agrupar_por=materia_prima');

        $resposta->assertOk()
            ->assertJsonPath('data.0.rotulo', 'Manga Tommy in natura')
            ->assertJsonPath('data.0.consumo_materia_prima', '500.0000')
            ->assertJsonPath('data.0.custo_materia_prima', '1000.00')
            ->assertJsonPath('data.0.rendimento_pct', null)
            ->assertJsonPath('data.0.volume_produzido', null);
    }

    public function test_relatorio_de_producao_em_json(): void
    {
        $this->lote('PMA-20260601-001', 300, 500, 2.0, null, '2026-06-01', 100);

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/relatorios/producao')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.codigo_lote', 'PMA-20260601-001')
            ->assertJsonPath('data.0.data_fabricacao', '01/06/2026')
            ->assertJsonPath('data.0.rendimento_pct', '60.00')
            ->assertJsonPath('resumo.quantidade_lotes', 1);
    }

    public function test_relatorio_em_csv_abre_no_excel_brasileiro(): void
    {
        $this->lote('PMA-20260601-001', 300, 500, 2.0, null, '2026-06-01');

        $resposta = $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->get('/api/relatorios/custos?formato=csv');

        $resposta->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload();

        $conteudo = $resposta->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $conteudo, 'CSV deve comecar com BOM UTF-8');
        $this->assertStringContainsString(';', $conteudo);

        $this->assertStringContainsString('1000,00', $conteudo);
        $this->assertStringContainsString('PMA-20260601-001', $conteudo);
    }

    public function test_formato_invalido_e_rejeitado(): void
    {
        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/relatorios/producao?formato=pdf')
            ->assertStatus(422)
            ->assertJsonValidationErrors('formato');
    }

    public function test_painel_exige_autenticacao(): void
    {
        $this->getJson('/api/indicadores')->assertUnauthorized();
        $this->getJson('/api/relatorios/producao')->assertUnauthorized();
    }

    public function test_funcionario_nao_ve_o_painel_nem_os_relatorios(): void
    {
        $this->lote('PMA-20260601-001', 300, 500);
        $funcionario = User::factory()->funcionario()->create();

        foreach (['/api/indicadores', '/api/indicadores/series', '/api/indicadores/comparativo', '/api/relatorios/producao', '/api/relatorios/custos', '/api/relatorios/periodo/pdf'] as $rota) {
            $this->actingAs($funcionario, 'sanctum')->getJson($rota)->assertForbidden();
        }

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores')
            ->assertOk();
    }

    public function test_painel_nao_aceita_lancamento(): void
    {
        $admin = User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/indicadores', [])->assertStatus(405);
        $this->actingAs($admin, 'sanctum')->postJson('/api/relatorios/producao', [])->assertStatus(405);
    }

    public function test_lotes_excluidos_ficam_fora_do_painel(): void
    {
        $produto = Produto::factory()->create();
        $this->lote('PMA-20260601-001', 300, 500, 2.0, $produto);
        $this->lote('PMA-20260602-001', 300, 500, 2.0, $produto)->delete();

        $this->actingAs(User::factory()->gerente()->create(), 'sanctum')
            ->getJson('/api/indicadores')
            ->assertOk()
            ->assertJsonPath('data.quantidade_lotes', 1)
            ->assertJsonPath('data.volume_produzido', '300.0000');
    }
}
