<?php

namespace Tests\Feature;

use App\Models\Lote;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class HojeNoFusoTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create();
        $this->travelTo(Carbon::parse('2026-10-30 21:30', 'America/Sao_Paulo'));
    }

    public function test_hoje_e_o_dia_de_sao_paulo_mesmo_quando_em_utc_ja_virou(): void
    {
        $this->assertSame('2026-10-31 00:30:00', now()->toDateTimeString());
        $this->assertSame('2026-10-30', Limites::hoje()->toDateString());
        $this->assertSame('UTC', Limites::hoje()->getTimezone()->getName());
        $this->assertSame('2021-10-30', Limites::dataMinima());
        $this->assertSame('2046-10-30', Limites::dataMaxima());
        $this->assertSame('2026-10-30', Limites::paraInterface()['hoje']);
        $this->assertSame('America/Sao_Paulo', Limites::paraInterface()['fuso']);
    }

    public function test_as_quatro_datas_aceitam_hoje_e_recusam_amanha(): void
    {
        $casos = [
            ['POST', '/api/recebimentos', 'data_recebimento', 'A data de recebimento não pode estar no futuro.'],
            ['POST', '/api/recebimentos/nfe', 'data_recebimento', 'A data de recebimento não pode estar no futuro.'],
            ['POST', '/api/lotes', 'data_fabricacao', 'A data de fabricação não pode estar no futuro.'],
            ['POST', '/api/expedicoes', 'data_expedicao', 'A data da expedição não pode estar no futuro.'],
        ];

        foreach ($casos as [$metodo, $caminho, $campo, $mensagem]) {
            $this->actingAs($this->gerente, 'sanctum')->json($metodo, $caminho, [$campo => '2026-10-31'])
                ->assertUnprocessable()
                ->assertJsonPath("errors.{$campo}.0", $mensagem);

            $this->actingAs($this->gerente, 'sanctum')->json($metodo, $caminho, [$campo => '2026-10-30'])
                ->assertJsonMissingValidationErrors($campo);
        }
    }

    public function test_validade_de_hoje_ainda_nao_venceu_no_estoque(): void
    {
        $venceHoje = Recebimento::factory()->comQuantidade(10)->create(['data_recebimento' => '2026-10-01', 'data_validade' => '2026-10-30']);
        $venceAmanha = Recebimento::factory()->comQuantidade(10)->create(['data_recebimento' => '2026-10-01', 'data_validade' => '2026-10-31']);

        $dias = collect($this->actingAs($this->gerente, 'sanctum')->getJson('/api/estoque/lotes')->assertOk()->json('data'))
            ->pluck('dias_para_vencer', 'recebimento_id');

        $this->assertSame(0, $dias[$venceHoje->id]);
        $this->assertSame(1, $dias[$venceAmanha->id]);
    }

    public function test_produto_acabado_que_vence_hoje_nao_conta_como_vencido(): void
    {
        $lote = Lote::factory()->create(['quantidade_produzida' => 10, 'data_fabricacao' => '2026-10-01', 'data_validade' => '2026-10-30']);

        $resposta = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/estoque/produtos')->assertOk();

        $this->assertSame(0, $resposta->json('data.0.dias_para_vencer'));
        $this->assertSame(0, collect($resposta->json('resumo'))->firstWhere('produto_id', $lote->produto_id)['lotes_vencidos_com_saldo']);

        $vencendo = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/estoque/alertas?dias=1')
            ->assertOk()
            ->json('data.produto_vencendo');

        $this->assertSame(0, collect($vencendo)->firstWhere('lote_id', $lote->id)['dias_para_vencer']);
    }

    public function test_relatorio_sem_data_final_usa_o_dia_de_sao_paulo_no_nome(): void
    {
        $this->actingAs($this->gerente, 'sanctum')->get('/api/relatorios/producao?formato=csv')
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=relatorio-producao-inicio-a-20261030.csv');
    }
}
