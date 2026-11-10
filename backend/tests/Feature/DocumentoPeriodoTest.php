<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\DocumentoPeriodoService;
use App\Support\FiltroDeLotes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentoPeriodoTest extends TestCase
{
    use RefreshDatabase;

    private User $gestor;

    private Produto $manga;

    protected function setUp(): void
    {
        parent::setUp();

        $empresa = Empresa::factory()->create([
            'razao_social' => 'Polpa do Vale Agroindústria Ltda',
            'cnpj' => '11222333000181',
        ]);

        $this->gestor = User::factory()->gerente()->for($empresa)->create(['name' => 'Gustavo']);
        $this->manga = Produto::factory()->for($empresa)->create(['nome' => 'Polpa de Manga']);
        $goiaba = Produto::factory()->for($empresa)->create(['nome' => 'Polpa de Goiaba']);

        $this->lote($empresa, $this->manga, 'PMA-20260705-001', '2026-07-05', 100, 160);
        $this->lote($empresa, $goiaba, 'PGO-20260810-001', '2026-08-10', 70, 100);
        $this->lote($empresa, $this->manga, 'PMA-20260320-001', '2026-03-20', 50, 80);
    }

    private function lote(Empresa $empresa, Produto $produto, string $codigo, string $data, float $produzido, float $consumido): void
    {
        $lote = Lote::factory()->for($empresa)->create([
            'codigo_lote' => $codigo,
            'produto_id' => $produto->id,
            'data_fabricacao' => $data,
            'quantidade_produzida' => $produzido,
            'unidade_medida' => 'kg',
        ]);

        LoteMateriaPrima::factory()
            ->doRecebimento(Recebimento::factory()->for($empresa)->create(['quantidade_recebida' => 1000]))
            ->create(['lote_id' => $lote->id, 'quantidade_utilizada' => $consumido, 'principal' => true]);
    }

    private function html(array $filtros): string
    {
        $this->actingAs($this->gestor);

        return app(DocumentoPeriodoService::class)->html(FiltroDeLotes::de($filtros), $this->gestor);
    }

    public function test_baixa_um_pdf_de_verdade_com_o_periodo_no_nome(): void
    {
        $resposta = $this->actingAs($this->gestor, 'sanctum')
            ->get('/api/relatorios/periodo/pdf?data_inicio=2026-07-01&data_fim=2026-09-30')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString(
            'resumo-da-producao-20260701-a-20260930.pdf',
            $resposta->headers->get('Content-Disposition'),
        );
        $this->assertStringStartsWith('%PDF-', $resposta->getContent());
    }

    public function test_respeita_o_periodo_e_traz_indicadores_e_lotes(): void
    {
        $html = $this->html(['data_inicio' => '2026-07-01', 'data_fim' => '2026-09-30']);

        foreach ([
            'Polpa do Vale Agroindústria Ltda',
            'De 01/07/2026 a 30/09/2026',
            'Todos os produtos',
            '2 lotes fabricados entre 05/07/2026 e 10/08/2026',
            '170 kg',
            'Por produto',
            'PMA-20260705-001',
            'PGO-20260810-001',
            '62,50%',
            'por Gustavo',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $html);
        }

        $this->assertStringNotContainsString('PMA-20260320-001', $html);
    }

    public function test_filtro_por_produto_some_com_a_tabela_por_produto(): void
    {
        $html = $this->html(['produto_id' => $this->manga->id]);

        $this->assertStringContainsString('Todo o histórico', $html);
        $this->assertStringContainsString('PMA-20260320-001', $html);
        $this->assertStringNotContainsString('PGO-20260810-001', $html);
        $this->assertStringNotContainsString('Por produto', $html);
    }

    public function test_periodo_sem_lotes_avisa_em_vez_de_mostrar_zeros(): void
    {
        $html = $this->html(['data_inicio' => '2025-01-01', 'data_fim' => '2025-01-31']);

        $this->assertStringContainsString('Nenhum lote fabricado no recorte escolhido.', $html);
        $this->assertStringNotContainsString('Lotes do período', $html);
    }

    public function test_outra_empresa_recebe_o_documento_so_com_os_proprios_lotes(): void
    {
        $intruso = User::factory()->gerente()->for(Empresa::factory())->create();
        $this->actingAs($intruso);

        $html = app(DocumentoPeriodoService::class)->html(FiltroDeLotes::de([]), $intruso);

        $this->assertStringContainsString('Nenhum lote fabricado no recorte escolhido.', $html);
        $this->assertStringNotContainsString('PMA-20260705-001', $html);
    }

    public function test_documento_exige_autenticacao(): void
    {
        $this->getJson('/api/relatorios/periodo/pdf')->assertUnauthorized();
    }

    public function test_com_lotes_demais_pede_para_escolher_um_periodo_em_vez_de_gerar_o_pdf(): void
    {
        $empresa = $this->gestor->empresa;
        $lotesDeJunho = fn (int $quantos) => Lote::factory()->for($empresa)->count($quantos)->create([
            'produto_id' => $this->manga->id,
            'user_id' => $this->gestor->id,
            'data_fabricacao' => '2026-06-15',
            'data_validade' => '2027-06-15',
        ]);
        $documento = app(DocumentoPeriodoService::class);

        $lotesDeJunho(DocumentoPeriodoService::LOTES_MAXIMOS_NO_PDF - 3);
        $documento->conferirTamanho(FiltroDeLotes::de([]));

        $lotesDeJunho(1);

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/relatorios/periodo/pdf')
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'O resumo em PDF sai com até 300 lotes, e todo o histórico tem 301. Escolha um período em Produzidos de e Até e exporte de novo.',
            );

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/relatorios/periodo/pdf?data_inicio=2026-01-01&data_fim=2026-12-31')
            ->assertUnprocessable()
            ->assertJsonPath(
                'message',
                'O resumo em PDF sai com até 300 lotes, e o período escolhido tem 301. Escolha um período menor em Produzidos de e Até e exporte de novo.',
            );

        $this->actingAs($this->gestor, 'sanctum')
            ->get('/api/relatorios/periodo/pdf?data_inicio=2026-07-01&data_fim=2026-09-30')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
