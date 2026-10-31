<?php

namespace Tests\Feature;

use App\Enums\OrgaoDeRegistro;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\DocumentoRastreabilidadeService;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentoRastreabilidadeTest extends TestCase
{
    use RefreshDatabase;

    private User $gestor;

    private Lote $lote;

    protected function setUp(): void
    {
        parent::setUp();

        $empresa = Empresa::factory()->create([
            'razao_social' => 'Polpa do Vale Agroindústria Ltda',
            'cnpj' => '11222333000181',
            'registro_orgao' => OrgaoDeRegistro::Mapa,
            'registro_numero' => 'PI-001234',
            'municipio' => 'União',
        ]);

        $this->gestor = User::factory()->gerente()->for($empresa)->create(['name' => 'Gustavo']);

        $fornecedor = Fornecedor::factory()->for($empresa)->create(['nome' => 'Fazenda Santa Rita']);
        $recebimento = Recebimento::factory()->for($empresa)->create([
            'fornecedor_id' => $fornecedor->id,
            'numero_lote' => 'MA-202607-805',
            'procedencia' => 'Fazenda Santa Rita - Barras/PI',
            'documento_fiscal' => 'NF-e 7788',
            'quantidade_recebida' => 1000,
        ]);

        $this->lote = Lote::factory()->for($empresa)->create([
            'codigo_lote' => 'PMA-20260703-001',
            'produto_id' => Produto::factory()->for($empresa)->create(['nome' => 'Polpa de Manga'])->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => Limites::hoje()->subDays(10)->toDateString(),
            'data_validade' => Limites::hoje()->addYear()->toDateString(),
        ]);

        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create([
            'lote_id' => $this->lote->id,
            'quantidade_utilizada' => 160,
        ]);

        $expedicao = Expedicao::factory()->for($empresa)->create([
            'cliente_id' => Cliente::factory()->for($empresa)->create(['nome' => 'Sorveteria do Parque'])->id,
            'data_expedicao' => Limites::hoje()->subDays(2)->toDateString(),
            'documento_fiscal' => 'NF 004521',
        ]);

        ExpedicaoItem::factory()->create([
            'expedicao_id' => $expedicao->id,
            'lote_id' => $this->lote->id,
            'quantidade' => 60,
        ]);
    }

    public function test_baixa_um_pdf_de_verdade_com_nome_do_lote(): void
    {
        $resposta = $this->actingAs($this->gestor, 'sanctum')
            ->get('/api/rastreabilidade/lote/PMA-20260703-001/pdf')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringContainsString(
            'rastreabilidade-PMA-20260703-001.pdf',
            $resposta->headers->get('Content-Disposition'),
        );
        $this->assertStringStartsWith('%PDF-', $resposta->getContent());
    }

    public function test_documento_traz_empresa_origem_destino_e_saldo(): void
    {
        $html = app(DocumentoRastreabilidadeService::class)->htmlDoLote($this->lote, $this->gestor);

        foreach ([
            'Polpa do Vale Agroindústria Ltda',
            'CNPJ 11.222.333/0001-81',
            'MAPA PI-001234',
            'PMA-20260703-001',
            'MA-202607-805',
            'Fazenda Santa Rita',
            'Sorveteria do Parque',
            'NF 004521',
            'NF-e 7788',
            '40 kg',
            'por Gustavo',
        ] as $esperado) {
            $this->assertStringContainsString($esperado, $html);
        }
    }

    public function test_lote_de_outra_empresa_nao_gera_documento(): void
    {
        $intruso = User::factory()->gerente()->for(Empresa::factory())->create();

        $this->actingAs($intruso, 'sanctum')
            ->get('/api/rastreabilidade/lote/PMA-20260703-001/pdf')
            ->assertNotFound();
    }

    public function test_documento_exige_autenticacao(): void
    {
        $this->getJson('/api/rastreabilidade/lote/PMA-20260703-001/pdf')->assertUnauthorized();
    }
}
