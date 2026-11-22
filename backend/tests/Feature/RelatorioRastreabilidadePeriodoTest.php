<?php

namespace Tests\Feature;

use App\Enums\UnidadeMedida;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\RelatorioRastreabilidadePeriodoService;
use App\Support\EmpresaAtual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RelatorioRastreabilidadePeriodoTest extends TestCase
{
    use RefreshDatabase;

    private const INICIO = '2026-10-01';

    private const FIM = '2026-10-31';

    private Empresa $empresa;

    private User $gerente;

    private Produto $manga;

    private Produto $caixa;

    private Recebimento $recebimento;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create(['razao_social' => 'Agroindústria Exemplo Ltda']);
        $this->gerente = User::factory()->gerente()->for($this->empresa)->create(['name' => 'Carla Gestora']);

        $this->manga = Produto::factory()->for($this->empresa)->create(['nome' => 'Polpa de Manga']);
        $this->caixa = Produto::factory()->for($this->empresa)->create([
            'nome' => 'Kit de polpas', 'unidade_medida' => UnidadeMedida::Unidade->value,
        ]);

        $fruta = MateriaPrima::factory()->for($this->empresa)->create(['nome' => 'Manga in natura', 'unidade_medida' => 'kg']);
        $sitio = Fornecedor::factory()->for($this->empresa)->create(['nome' => 'Sitio Aurora']);
        $fazenda = Fornecedor::factory()->for($this->empresa)->create(['nome' => 'Fazenda Boa Vista']);

        $this->recebimento = $this->receber($fruta, $sitio, '2026-10-02', 500, 'MA-202610-001', 'NF-e 9001');
        $this->receber($fruta, $fazenda, '2026-10-20', 300, 'MA-202610-002', 'NF-e 9002');
        $this->receber($fruta, $sitio, '2026-09-28', 999, 'MA-202609-777', 'NF-e 8999');
    }

    private function receber(MateriaPrima $mp, Fornecedor $fornecedor, string $data, float $quantidade, string $lote, string $nota): Recebimento
    {
        return Recebimento::factory()->for($this->empresa)->create([
            'materia_prima_id' => $mp->id,
            'fornecedor_id' => $fornecedor->id,
            'data_recebimento' => $data,
            'quantidade_recebida' => $quantidade,
            'numero_lote' => $lote,
            'documento_fiscal' => $nota,
        ]);
    }

    private function lote(Produto $produto, string $codigo, string $fabricacao, float $quantidade): Lote
    {
        $lote = Lote::factory()->for($this->empresa)->create([
            'codigo_lote' => $codigo,
            'produto_id' => $produto->id,
            'unidade_medida' => $produto->unidade_medida,
            'quantidade_produzida' => $quantidade,
            'data_fabricacao' => $fabricacao,
            'data_validade' => '2027-12-31',
        ]);

        LoteMateriaPrima::factory()->doRecebimento($this->recebimento)->create([
            'lote_id' => $lote->id,
            'quantidade_utilizada' => 10,
        ]);

        return $lote;
    }

    private function expedir(Lote $lote, string $data, float $quantidade, ?Cliente $cliente = null, string $nota = 'NF 000001'): Expedicao
    {
        $expedicao = Expedicao::factory()->for($this->empresa)->create([
            'cliente_id' => ($cliente ?? Cliente::factory()->for($this->empresa)->create())->id,
            'data_expedicao' => $data,
            'documento_fiscal' => $nota,
        ]);

        ExpedicaoItem::factory()->create(['expedicao_id' => $expedicao->id, 'lote_id' => $lote->id, 'quantidade' => $quantidade]);

        return $expedicao;
    }

    /** @return array<string, mixed> */
    private function dados(?int $produtoId = null): array
    {
        return EmpresaAtual::usar($this->empresa, fn () => app(RelatorioRastreabilidadePeriodoService::class)
            ->dados(self::INICIO, self::FIM, $produtoId, $this->gerente));
    }

    private function html(): string
    {
        return EmpresaAtual::usar($this->empresa, fn () => app(RelatorioRastreabilidadePeriodoService::class)
            ->html(self::INICIO, self::FIM, null, $this->gerente));
    }

    private function url(array $parametros = []): string
    {
        return '/api/rastreabilidade/periodo/pdf?'.http_build_query(['data_inicio' => self::INICIO, 'data_fim' => self::FIM, ...$parametros]);
    }

    public function test_todo_nivel_que_consulta_a_rastreabilidade_baixa_o_pdf_em_anexo_e_sem_cache(): void
    {
        $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);

        foreach (['funcionario', 'gerente', 'administrador'] as $nivel) {
            $usuario = User::factory()->{$nivel}()->for($this->empresa)->create();

            $resposta = $this->actingAs($usuario, 'sanctum')->get($this->url())
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');

            $this->assertStringContainsString('attachment; filename="rastreabilidade-2026-10-01-a-2026-10-31.pdf"', $resposta->headers->get('Content-Disposition'));
            $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));
            $this->assertStringStartsWith('%PDF-', $resposta->getContent());
        }
    }

    public function test_sem_conta_nao_gera(): void
    {
        $this->getJson($this->url())->assertUnauthorized();
    }

    public function test_as_datas_sao_obrigatorias_e_o_fim_nao_vem_antes_do_inicio(): void
    {
        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/rastreabilidade/periodo/pdf')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['data_inicio', 'data_fim']);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson($this->url(['data_inicio' => '2026-10-31', 'data_fim' => '2026-10-01']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['data_fim']);
    }

    public function test_entrada_de_materia_prima_soma_os_recebimentos_do_periodo_com_os_fornecedores(): void
    {
        $dados = $this->dados();

        $this->assertCount(1, $dados['entradas']);
        $this->assertSame('Manga in natura', $dados['entradas'][0]['materia_prima']);
        $this->assertSame(800.0, $dados['entradas'][0]['quantidade']);
        $this->assertSame('kg', $dados['entradas'][0]['unidade']);
        $this->assertSame(2, $dados['entradas'][0]['recebimentos']);
        $this->assertSame('Fazenda Boa Vista, Sitio Aurora', $dados['entradas'][0]['fornecedores']);
        $this->assertSame(['kg' => 800.0], $dados['totais_de_entrada']);
    }

    public function test_producao_expedicao_e_saldo_no_fim_do_periodo_por_produto(): void
    {
        $antigo = $this->lote($this->manga, 'PMA-20260910-001', '2026-09-10', 200);
        $novo = $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);
        $this->lote($this->manga, 'PMA-20261103-001', '2026-11-03', 500);

        $teresina = Cliente::factory()->for($this->empresa)->create(['municipio' => 'Teresina', 'uf' => 'PI']);
        $uniao = Cliente::factory()->for($this->empresa)->create(['municipio' => 'União', 'uf' => 'PI']);
        $this->expedir($antigo, '2026-09-20', 50, $teresina);
        $this->expedir($antigo, '2026-10-10', 30, $uniao);
        $this->expedir($novo, '2026-10-15', 40, $teresina);
        $this->expedir($novo, '2026-11-02', 20, $uniao);

        $manga = collect($this->dados()['produtos'])->firstWhere('produto', 'Polpa de Manga');

        $this->assertSame(100.0, $manga['produzido']);
        $this->assertSame(70.0, $manga['expedido']);
        $this->assertSame(180.0, $manga['saldo']);
        $this->assertSame('Teresina/PI, União/PI', $manga['destinos']);
    }

    public function test_totais_por_unidade_nao_somam_kg_com_un(): void
    {
        $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);
        $this->lote($this->caixa, 'KIT-20261006-001', '2026-10-06', 12);

        $totais = $this->dados()['totais_por_unidade'];

        $this->assertSame(100.0, $totais['kg']['produzido']);
        $this->assertSame(12.0, $totais['un']['produzido']);
        $this->assertCount(2, $totais);
    }

    public function test_lotes_do_periodo_com_origem_destino_e_as_expedicoes_fora_do_periodo(): void
    {
        $antigo = $this->lote($this->manga, 'PMA-20260910-001', '2026-09-10', 200);
        $novo = $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);
        $this->lote($this->manga, 'PMA-20260801-001', '2026-08-01', 50);

        $cliente = Cliente::factory()->for($this->empresa)->create(['nome' => 'Mercado Central', 'municipio' => 'Altos', 'uf' => 'PI']);
        $this->expedir($antigo, '2026-09-20', 50, $cliente, 'NF 000010');
        $this->expedir($antigo, '2026-10-10', 30, $cliente, 'NF 000011');
        $this->expedir($novo, '2026-11-02', 20, $cliente, 'NF 000012');
        $this->expedir($novo, '2026-11-09', 20, $cliente, 'NF 000013');

        $lotes = collect($this->dados()['lotes'])->keyBy('codigo_lote');

        $this->assertEqualsCanonicalizing(['PMA-20260910-001', 'PMA-20261005-001'], $lotes->keys()->all());

        $this->assertSame('MA-202610-001', $lotes['PMA-20261005-001']['origens'][0]['lote_do_fornecedor']);
        $this->assertSame('Sitio Aurora', $lotes['PMA-20261005-001']['origens'][0]['fornecedor']);
        $this->assertSame('NF-e 9001', $lotes['PMA-20261005-001']['origens'][0]['nota_fiscal']);

        $this->assertCount(1, $lotes['PMA-20260910-001']['destinos']);
        $this->assertSame('NF 000011', $lotes['PMA-20260910-001']['destinos'][0]['nota_fiscal']);
        $this->assertSame('Altos/PI', $lotes['PMA-20260910-001']['destinos'][0]['municipio']);
        $this->assertSame(1, $lotes['PMA-20260910-001']['fora_do_periodo']);

        $this->assertSame([], $lotes['PMA-20261005-001']['destinos']);
        $this->assertSame(2, $lotes['PMA-20261005-001']['fora_do_periodo']);

        $html = $this->html();
        $this->assertStringContainsString('+ 1 expedição fora do período', $html);
        $this->assertStringContainsString('+ 2 expedições fora do período', $html);
    }

    public function test_lote_e_expedicao_excluidos_ficam_fora(): void
    {
        $lote = $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);
        $this->lote($this->manga, 'PMA-20261006-001', '2026-10-06', 70)->delete();
        $this->expedir($lote, '2026-10-12', 40)->delete();

        $dados = $this->dados();
        $manga = collect($dados['produtos'])->firstWhere('produto', 'Polpa de Manga');

        $this->assertSame(['PMA-20261005-001'], array_column($dados['lotes'], 'codigo_lote'));
        $this->assertSame(100.0, $manga['produzido']);
        $this->assertSame(0.0, $manga['expedido']);
        $this->assertSame(100.0, $manga['saldo']);
    }

    public function test_so_entram_os_dados_da_empresa_da_conta(): void
    {
        $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);

        $outra = Empresa::factory()->create();
        Lote::factory()->for($outra)->create(['codigo_lote' => 'OUT-20261005-001', 'data_fabricacao' => '2026-10-05']);
        Recebimento::factory()->for($outra)->create(['data_recebimento' => '2026-10-05', 'quantidade_recebida' => 123]);

        $dados = $this->dados();

        $this->assertSame(['PMA-20261005-001'], array_column($dados['lotes'], 'codigo_lote'));
        $this->assertSame(800.0, array_sum(array_column($dados['entradas'], 'quantidade')));
        $this->assertStringNotContainsString('OUT-20261005-001', $this->html());
    }

    public function test_o_filtro_de_produto_recorta_a_producao_e_os_lotes(): void
    {
        $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);
        $this->lote($this->caixa, 'KIT-20261006-001', '2026-10-06', 12);

        $dados = $this->dados($this->caixa->id);

        $this->assertSame(['Kit de polpas'], array_column($dados['produtos'], 'produto'));
        $this->assertSame(['KIT-20261006-001'], array_column($dados['lotes'], 'codigo_lote'));
        $this->assertSame('Kit de polpas', $dados['produto']);
    }

    public function test_acima_de_300_lotes_pede_um_periodo_menor(): void
    {
        Lote::factory()->count(301)->for($this->empresa)->create([
            'produto_id' => $this->manga->id,
            'data_fabricacao' => '2026-10-10',
            'user_id' => $this->gerente->id,
        ]);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson($this->url())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'O relatório sai com até 300 lotes, e o período escolhido tem 301. Escolha um período menor.');
    }

    public function test_o_pdf_nao_traz_dinheiro_e_avisa_o_que_fica_de_fora(): void
    {
        $lote = $this->lote($this->manga, 'PMA-20261005-001', '2026-10-05', 100);
        $this->expedir($lote, '2026-10-12', 40);

        $html = $this->html();

        $this->assertStringContainsString('Relatório de rastreabilidade do período', $html);
        $this->assertStringContainsString('01/10/2026 a 31/10/2026', $html);
        $this->assertStringContainsString('Agroindústria Exemplo Ltda', $html);
        $this->assertStringContainsString('por Carla Gestora', $html);
        $this->assertStringContainsString('Este relatório não inclui recolhimento nem descarte, que não são registrados no sistema.', $html);
        $this->assertStringNotContainsString('R$', $html);
        $this->assertStringNotContainsStringIgnoringCase('custo', $html);
        $this->assertStringNotContainsStringIgnoringCase('preço', $html);
    }

    public function test_o_numero_de_consultas_nao_cresce_com_os_lotes(): void
    {
        $contar = function (int $lotes): int {
            DB::table('expedicao_itens')->delete();
            DB::table('expedicoes')->delete();
            DB::table('lote_materias_primas')->delete();
            DB::table('lotes')->delete();

            for ($i = 1; $i <= $lotes; $i++) {
                $lote = $this->lote($this->manga, sprintf('PMA-20261005-%03d', $i), '2026-10-05', 100);
                $this->expedir($lote, '2026-10-12', 10);
            }

            $this->gerente->unsetRelation('empresa');
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->dados();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };

        $this->assertSame($contar(2), $contar(8));
    }
}
