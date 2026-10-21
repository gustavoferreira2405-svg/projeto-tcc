<?php

namespace Tests\Feature;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OpcoesDeBuscaTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    private User $funcionario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create();
        $this->funcionario = User::factory()->funcionario()->create();
    }

    /** @return list<string> */
    private function nomes(string $url, ?User $usuario = null): array
    {
        return collect($this->actingAs($usuario ?? $this->gerente, 'sanctum')->getJson($url)->assertOk()->json('data'))
            ->pluck('nome')
            ->all();
    }

    public function test_busca_sem_diferenciar_acento_nem_maiusculas(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Maçã']);
        Produto::factory()->create(['nome' => 'Polpa de Manga']);

        foreach (['maca', 'MAÇÃ', 'Maçã', 'polpa maca'] as $termo) {
            $this->assertSame(['Polpa de Maçã'], $this->nomes('/api/produtos/opcoes?busca='.urlencode($termo)), $termo);
        }

        Cliente::factory()->create(['nome' => 'Mercado do Zé', 'municipio' => 'São João do Piauí']);
        Cliente::factory()->create(['nome' => 'Sorveteria Gelada', 'municipio' => 'Teresina']);

        $this->assertSame(['Mercado do Zé'], $this->nomes('/api/clientes/opcoes?busca=sao+joao'));
        $this->assertSame(['Mercado do Zé'], $this->nomes('/api/clientes/opcoes?busca=ze'));
    }

    public function test_a_busca_usa_a_funcao_sem_acento_do_banco(): void
    {
        $this->assertSame('Acai Maca', DB::scalar("select sem_acento('Açaí Maçã')"));
        $this->assertSame(1, DB::scalar("select count(*) from pg_indexes where indexname = 'produtos_nome_sem_acento'"));
    }

    public function test_quem_comeca_pelo_termo_vem_primeiro(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Acerola']);
        Produto::factory()->create(['nome' => 'Acerola congelada']);

        $this->assertSame(['Acerola congelada', 'Polpa de Acerola'], $this->nomes('/api/produtos/opcoes?busca=acerola'));
    }

    public function test_limite_de_resultados_e_total(): void
    {
        foreach (range(1, 30) as $numero) {
            Produto::factory()->create(['nome' => sprintf('Produto %02d', $numero)]);
        }

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos/opcoes')
            ->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('total', 30);

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos/opcoes?limite=5&busca=produto')
            ->assertOk()->assertJsonCount(5, 'data')->assertJsonPath('total', 30)
            ->assertJsonPath('data.0.nome', 'Produto 01');

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos/opcoes?limite=51')->assertStatus(422);
        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos/opcoes?limite=0')->assertStatus(422);
    }

    public function test_curingas_digitados_sao_texto_comum(): void
    {
        Produto::factory()->create(['nome' => 'Néctar 100% fruta']);
        Produto::factory()->create(['nome' => 'Néctar de caju']);
        Produto::factory()->create(['nome' => 'Polpa_teste']);
        Produto::factory()->create(['nome' => 'Polpa-teste']);

        $this->assertSame(['Néctar 100% fruta'], $this->nomes('/api/produtos/opcoes?busca='.urlencode('%')));
        $this->assertSame(['Polpa_teste'], $this->nomes('/api/produtos/opcoes?busca='.urlencode('a_t')));
    }

    public function test_ativos_filtra_e_id_devolve_o_registro_mesmo_inativo(): void
    {
        Produto::factory()->create(['nome' => 'Polpa ativa']);
        $inativo = Produto::factory()->inativo()->create(['nome' => 'Polpa antiga']);

        $this->assertSame(['Polpa antiga', 'Polpa ativa'], $this->nomes('/api/produtos/opcoes'));
        $this->assertSame(['Polpa ativa'], $this->nomes('/api/produtos/opcoes?ativos=1'));

        $this->actingAs($this->gerente, 'sanctum')->getJson("/api/produtos/opcoes?id={$inativo->id}&ativos=1")
            ->assertOk()
            ->assertExactJson([
                'data' => [['id' => $inativo->id, 'nome' => 'Polpa antiga', 'unidade_medida' => 'kg', 'ativo' => false]],
                'total' => 1,
            ]);
    }

    public function test_devolve_so_os_campos_necessarios(): void
    {
        Fornecedor::factory()->create(['nome' => 'Cooperativa do Vale', 'documento' => '11222333000181']);

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/fornecedores/opcoes?busca=11222')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonStructure(['data' => [['id', 'nome', 'documento']], 'total'])
            ->assertJsonMissingPath('data.0.contato');
    }

    public function test_nao_mostra_registros_de_outra_empresa(): void
    {
        $outra = Empresa::factory()->create();
        $daOutra = Produto::factory()->for($outra)->create(['nome' => 'Polpa da outra empresa']);
        Produto::factory()->create(['nome' => 'Polpa da casa']);

        $this->assertSame(['Polpa da casa'], $this->nomes('/api/produtos/opcoes?busca=polpa'));
        $this->assertSame([], $this->nomes("/api/produtos/opcoes?id={$daOutra->id}"));
    }

    public function test_recebimentos_com_saldo_da_materia_prima_e_sem_custo_para_o_funcionario(): void
    {
        $manga = MateriaPrima::factory()->create(['nome' => 'Manga Tommy']);
        $caju = MateriaPrima::factory()->create(['nome' => 'Caju']);
        $comSaldo = Recebimento::factory()->comQuantidade(100)->create(['materia_prima_id' => $manga->id, 'numero_lote' => 'MA-001', 'custo_unitario' => 2.5]);
        $esgotado = Recebimento::factory()->comQuantidade(50)->create(['materia_prima_id' => $manga->id, 'numero_lote' => 'MA-002']);
        Recebimento::factory()->comQuantidade(80)->create(['materia_prima_id' => $caju->id, 'numero_lote' => 'CA-001']);
        $lote = Lote::factory()->create();
        LoteMateriaPrima::factory()->create(['lote_id' => $lote->id, 'recebimento_id' => $esgotado->id, 'materia_prima_id' => $manga->id, 'quantidade_utilizada' => 50]);
        LoteMateriaPrima::factory()->create(['lote_id' => Lote::factory()->create()->id, 'recebimento_id' => $comSaldo->id, 'materia_prima_id' => $manga->id, 'quantidade_utilizada' => 30]);

        $resposta = $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/recebimentos/opcoes?com_saldo=1&busca=manga')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.numero_lote', 'MA-001')
            ->assertJsonPath('data.0.saldo', '70.0000')
            ->assertJsonPath('data.0.materia_prima.nome', 'Manga Tommy');
        $this->assertEquals(2.5, $resposta->json('data.0.custo_unitario'));

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson("/api/recebimentos/opcoes?com_saldo=1&lote_id={$lote->id}&materia_prima_id={$manga->id}")
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonFragment(['numero_lote' => 'MA-002', 'saldo' => '50.0000']);

        $this->actingAs($this->funcionario, 'sanctum')
            ->getJson('/api/recebimentos/opcoes?busca=ma-001')
            ->assertOk()
            ->assertJsonPath('data.0.numero_lote', 'MA-001')
            ->assertJsonMissingPath('data.0.custo_unitario');
    }

    public function test_entregas_validas_na_data_de_fabricacao_e_quantas_vencidas_ficaram_de_fora(): void
    {
        $manga = MateriaPrima::factory()->create(['nome' => 'Manga Tommy']);
        $caju = MateriaPrima::factory()->create(['nome' => 'Caju']);
        Recebimento::factory()->comQuantidade(10)->create(['materia_prima_id' => $manga->id, 'numero_lote' => 'MA-VALE', 'data_validade' => '2026-10-21']);
        Recebimento::factory()->comQuantidade(10)->create(['materia_prima_id' => $manga->id, 'numero_lote' => 'MA-SEM', 'data_validade' => null]);
        Recebimento::factory()->comQuantidade(10)->create(['materia_prima_id' => $manga->id, 'numero_lote' => 'MA-VENCEU', 'data_validade' => '2026-10-20']);
        Recebimento::factory()->comQuantidade(10)->create(['materia_prima_id' => $caju->id, 'numero_lote' => 'CA-VENCEU', 'data_validade' => '2026-09-30']);

        $resposta = $this->actingAs($this->funcionario, 'sanctum')
            ->getJson('/api/recebimentos/opcoes?com_saldo=1&validos_em=2026-10-21')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('vencidos', 2);
        $this->assertEqualsCanonicalizing(['MA-VALE', 'MA-SEM'], collect($resposta->json('data'))->pluck('numero_lote')->all());

        $this->actingAs($this->funcionario, 'sanctum')
            ->getJson('/api/recebimentos/opcoes?com_saldo=1&validos_em=2026-10-21&busca=caju')
            ->assertJsonPath('total', 0)
            ->assertJsonPath('vencidos', 1);

        $this->actingAs($this->funcionario, 'sanctum')
            ->getJson('/api/recebimentos/opcoes?com_saldo=1&validos_em=2026-09-30')
            ->assertJsonPath('total', 4)
            ->assertJsonPath('vencidos', 0);
    }

    public function test_recebimento_com_lote_excluido_volta_a_ter_saldo(): void
    {
        $recebimento = Recebimento::factory()->comQuantidade(40)->create(['numero_lote' => 'GO-010']);
        $lote = Lote::factory()->create();
        LoteMateriaPrima::factory()->create(['lote_id' => $lote->id, 'recebimento_id' => $recebimento->id, 'materia_prima_id' => $recebimento->materia_prima_id, 'quantidade_utilizada' => 40]);

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/recebimentos/opcoes?com_saldo=1')->assertJsonPath('total', 0);

        $lote->delete();

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/recebimentos/opcoes?com_saldo=1')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.saldo', '40.0000');
    }

    public function test_lotes_para_expedicao_sem_vencidos_sem_os_escolhidos_e_sem_corte_de_200(): void
    {
        $produto = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);
        $valido = Lote::factory()->create(['produto_id' => $produto->id, 'codigo_lote' => 'PGO-20261001-001', 'quantidade_produzida' => 100, 'data_fabricacao' => '2026-10-01', 'data_validade' => '2026-12-31']);
        $vencido = Lote::factory()->create(['produto_id' => $produto->id, 'codigo_lote' => 'PGO-20260101-001', 'quantidade_produzida' => 100, 'data_validade' => '2026-03-01']);
        $escolhido = Lote::factory()->create(['produto_id' => $produto->id, 'codigo_lote' => 'PGO-20261002-001', 'quantidade_produzida' => 100, 'data_fabricacao' => '2026-10-02', 'data_validade' => '2027-01-31']);
        $esgotado = Lote::factory()->create(['produto_id' => $produto->id, 'codigo_lote' => 'PGO-20261003-001', 'quantidade_produzida' => 60, 'data_fabricacao' => '2026-10-03', 'data_validade' => '2027-01-31']);
        $expedicao = Expedicao::factory()->create();
        ExpedicaoItem::factory()->create(['expedicao_id' => $expedicao->id, 'lote_id' => $esgotado->id, 'quantidade' => 60]);
        ExpedicaoItem::factory()->create(['expedicao_id' => Expedicao::factory()->create()->id, 'lote_id' => $valido->id, 'quantidade' => 25]);

        $codigos = fn (string $url) => collect($this->actingAs($this->funcionario, 'sanctum')->getJson($url)->assertOk()->json('data'))->pluck('codigo_lote')->all();

        $this->assertSame(
            ['PGO-20261001-001'],
            $codigos("/api/lotes/opcoes?com_saldo=1&validos_em=2026-10-21&excluir[]={$escolhido->id}"),
        );
        $this->assertSame(
            ['PGO-20261001-001', 'PGO-20261002-001', 'PGO-20261003-001'],
            $codigos("/api/lotes/opcoes?com_saldo=1&validos_em=2026-10-21&expedicao_id={$expedicao->id}"),
        );

        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/lotes/opcoes?com_saldo=1&busca=goiaba&validos_em=2026-10-21')
            ->assertJsonPath('data.0.saldo', '75.0000');

        $this->assertContains($vencido->codigo_lote, $codigos('/api/lotes/opcoes?busca=pgo-2026'));

        Lote::factory()->count(205)->create(['produto_id' => $produto->id, 'quantidade_produzida' => 10, 'data_validade' => '2027-06-30']);

        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/lotes/opcoes?com_saldo=1&validos_em=2026-10-21&limite=50')
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('total', 207);
    }

    public function test_lotes_informam_quantos_vencidos_ficaram_de_fora(): void
    {
        $goiaba = Produto::factory()->create(['nome' => 'Polpa de Goiaba']);
        $manga = Produto::factory()->create(['nome' => 'Polpa de Manga']);
        Lote::factory()->create(['produto_id' => $goiaba->id, 'quantidade_produzida' => 10, 'data_validade' => '2026-12-31']);
        Lote::factory()->count(2)->create(['produto_id' => $goiaba->id, 'quantidade_produzida' => 10, 'data_validade' => '2026-09-30']);
        Lote::factory()->create(['produto_id' => $manga->id, 'quantidade_produzida' => 10, 'data_validade' => '2026-10-20']);
        Lote::factory()->create(['produto_id' => $manga->id, 'quantidade_produzida' => 10, 'data_validade' => '2026-10-21']);
        $esgotado = Lote::factory()->create(['produto_id' => $manga->id, 'quantidade_produzida' => 10, 'data_validade' => '2026-01-31']);
        ExpedicaoItem::factory()->create(['expedicao_id' => Expedicao::factory()->create()->id, 'lote_id' => $esgotado->id, 'quantidade' => 10]);

        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/lotes/opcoes?com_saldo=1&validos_em=2026-10-21')
            ->assertJsonPath('total', 2)
            ->assertJsonPath('vencidos', 3);

        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/lotes/opcoes?com_saldo=1&validos_em=2026-10-21&busca=manga')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('vencidos', 1);

        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/lotes/opcoes?com_saldo=1')
            ->assertJsonPath('total', 5)
            ->assertJsonMissingPath('vencidos');
    }

    public function test_lotes_mais_recentes_primeiro_na_rastreabilidade(): void
    {
        Lote::factory()->create(['codigo_lote' => 'PAC-20260101-001', 'data_fabricacao' => '2026-01-01']);
        Lote::factory()->create(['codigo_lote' => 'PAC-20260901-001', 'data_fabricacao' => '2026-09-01']);

        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/lotes/opcoes?busca=pac')
            ->assertJsonPath('data.0.codigo_lote', 'PAC-20260901-001')
            ->assertJsonPath('data.1.codigo_lote', 'PAC-20260101-001');
    }

    public function test_sem_login_responde_401(): void
    {
        foreach (['produtos', 'materias-primas', 'fornecedores', 'clientes', 'recebimentos', 'lotes'] as $caminho) {
            $this->getJson("/api/{$caminho}/opcoes")->assertUnauthorized();
        }
    }

    public function test_cada_rota_obedece_a_propria_linha_da_matriz(): void
    {
        $rotas = [
            'produtos' => 'produtos',
            'materias_primas' => 'materias-primas',
            'fornecedores' => 'fornecedores',
            'clientes' => 'clientes',
            'recebimentos' => 'recebimentos',
            'lotes' => 'lotes',
        ];

        foreach ($rotas as $linha => $caminho) {
            config(["permissoes.opcoes.{$linha}" => []]);

            $this->actingAs($this->gerente, 'sanctum')->getJson("/api/{$caminho}/opcoes")->assertForbidden();

            foreach (array_diff_key($rotas, [$linha => true]) as $outro) {
                $this->actingAs($this->gerente, 'sanctum')->getJson("/api/{$outro}/opcoes")->assertOk();
            }

            config(['permissoes' => require config_path('permissoes.php')]);
        }
    }

    public function test_tambem_exige_a_permissao_de_consulta_do_cadastro(): void
    {
        config(['permissoes.cadastros.consultar' => []]);

        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/produtos/opcoes')->assertForbidden();
        $this->actingAs($this->gerente, 'sanctum')->getJson('/api/lotes/opcoes')->assertOk();
    }
}
