<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Cliente;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaDasLinhasTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    private Produto $produto;

    private Cliente $cliente;

    private Fornecedor $fornecedor;

    private Recebimento $manga;

    private Recebimento $outraManga;

    private Recebimento $acido;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create(['name' => 'Carlos Menezes']);
        $this->produto = Produto::factory()->create(['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg']);
        $this->cliente = Cliente::factory()->create(['nome' => 'Mercado Bom Preço']);
        $this->fornecedor = Fornecedor::factory()->create(['nome' => 'Sitio Boa Esperanca']);

        $manga = MateriaPrima::factory()->create(['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg']);
        $acido = MateriaPrima::factory()->create(['nome' => 'Acido citrico', 'unidade_medida' => 'kg']);

        $this->manga = $this->recebimento($manga, 'MA-0001', 2.85);
        $this->outraManga = $this->recebimento($manga, 'MA-0002', 2.85);
        $this->acido = $this->recebimento($acido, 'AC-0001', 18);
    }

    private function recebimento(MateriaPrima $materiaPrima, string $numeroLote, float $preco): Recebimento
    {
        return Recebimento::factory()->create([
            'materia_prima_id' => $materiaPrima->id,
            'numero_lote' => $numeroLote,
            'fornecedor_id' => $this->fornecedor->id,
            'quantidade_recebida' => 1000,
            'custo_unitario' => $preco,
            'data_recebimento' => Limites::hoje()->subDays(2)->toDateString(),
            'data_validade' => Limites::hoje()->addMonth()->toDateString(),
            'user_id' => $this->gerente->id,
        ])->fresh();
    }

    /** @return array<string, mixed> */
    private function linha(Recebimento $recebimento, float $quantidade, bool $principal = false): array
    {
        return [
            'recebimento_id' => $recebimento->id,
            'quantidade_utilizada' => $quantidade,
            'principal' => $principal,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $linhas
     * @return array<string, mixed>
     */
    private function dadosDoLote(array $linhas): array
    {
        return [
            'produto_id' => $this->produto->id,
            'quantidade_produzida' => 30,
            'data_fabricacao' => Limites::hoje()->toDateString(),
            'data_validade' => Limites::hoje()->addMonth()->toDateString(),
            'materias_primas' => $linhas,
        ];
    }

    /** @param  array<int, array<string, mixed>>  $linhas */
    private function criarLote(User $quem, array $linhas): int
    {
        return $this->actingAs($quem, 'sanctum')
            ->postJson('/api/lotes', $this->dadosDoLote($linhas))
            ->assertCreated()
            ->json('data.id');
    }

    /** @param  array<int, array<string, mixed>>  $linhas */
    private function corrigirLote(User $quem, int $id, array $linhas): void
    {
        $this->actingAs($quem, 'sanctum')
            ->putJson("/api/lotes/{$id}", $this->dadosDoLote($linhas))
            ->assertOk();
    }

    private function loteProduzido(): Lote
    {
        return Lote::factory()->create([
            'produto_id' => $this->produto->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => Limites::hoje()->subDays(10)->toDateString(),
            'data_validade' => Limites::hoje()->addYear()->toDateString(),
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $itens
     * @return array<string, mixed>
     */
    private function dadosDaExpedicao(array $itens): array
    {
        return [
            'cliente_id' => $this->cliente->id,
            'data_expedicao' => Limites::hoje()->toDateString(),
            'documento_fiscal' => 'NF-e 1234',
            'itens' => $itens,
        ];
    }

    /**
     * @param  array<mixed>  $esperado
     * @param  array<mixed>  $guardado
     */
    private function assertMesmosValores(array $esperado, array $guardado): void
    {
        $ordenar = function (array $dados) use (&$ordenar): array {
            ksort($dados);

            return array_map(fn ($valor) => is_array($valor) ? $ordenar($valor) : $valor, $dados);
        };

        $this->assertSame($ordenar($esperado), $ordenar($guardado));
    }

    /** @return array<string, mixed> */
    private function ultimoRegistro(string $acao, ?User $quem = null): array
    {
        return $this->actingAs($quem ?? $this->gerente, 'sanctum')
            ->getJson("/api/auditoria?acao={$acao}")
            ->assertOk()
            ->json('data.0');
    }

    public function test_criar_lote_guarda_as_linhas_na_ordem_do_recebimento(): void
    {
        $this->criarLote($this->gerente, [$this->linha($this->acido, 0.5), $this->linha($this->manga, 50, true)]);

        $linhas = AuditLog::where('entidade', 'Lote')->where('acao', 'criou')->sole()->dados_novos['materias_primas'];

        $this->assertSame([$this->manga->id, $this->acido->id], array_column($linhas, 'recebimento_id'));
        $this->assertMesmosValores([
            'recebimento_id' => $this->manga->id,
            'recebimento' => $this->manga->codigo,
            'materia_prima_id' => $this->manga->materia_prima_id,
            'materia_prima' => 'Manga Tommy in natura',
            'quantidade_utilizada' => '50.0000',
            'unidade' => 'kg',
            'principal' => true,
            'custo_unitario' => '2.8500',
        ], $linhas[0]);

        $registro = $this->ultimoRegistro('criou');
        $this->assertSame('Matérias-primas consumidas', $registro['linhas']['titulo']);
        $this->assertSame([null, null], array_column($registro['linhas']['itens'], 'situacao'));
        $this->assertSame("Manga Tommy in natura, recebimento {$this->manga->codigo}, principal", $registro['linhas']['itens'][0]['descricao']);
        $this->assertSame('50 kg, R$ 2,85 por kg', $registro['linhas']['itens'][0]['detalhe']);
        $this->assertSame("Acido citrico, recebimento {$this->acido->codigo}", $registro['linhas']['itens'][1]['descricao']);
    }

    public function test_corrigir_so_a_quantidade_consumida_mostra_a_linha_e_nenhum_campo_do_cabecalho(): void
    {
        $id = $this->criarLote($this->gerente, [$this->linha($this->manga, 50, true)]);
        $this->corrigirLote($this->gerente, $id, [$this->linha($this->manga, 60, true)]);

        $guardado = AuditLog::where('entidade', 'Lote')->where('acao', 'atualizou')->sole();
        $this->assertSame('50.0000', $guardado->dados_anteriores['materias_primas'][0]['quantidade_utilizada']);
        $this->assertSame('60.0000', $guardado->dados_novos['materias_primas'][0]['quantidade_utilizada']);

        $registro = $this->ultimoRegistro('atualizou');
        $this->assertSame([], $registro['alteracoes']);
        $this->assertSame([[
            'situacao' => 'alterou',
            'descricao' => "Manga Tommy in natura, recebimento {$this->manga->codigo}, principal",
            'detalhe' => null,
            'mudancas' => [['rotulo' => 'Quantidade', 'de' => '50 kg', 'para' => '60 kg']],
        ]], $registro['linhas']['itens']);
    }

    public function test_trocar_o_recebimento_de_uma_linha_mostra_o_que_saiu_e_o_que_entrou(): void
    {
        $id = $this->criarLote($this->gerente, [$this->linha($this->manga, 50, true)]);
        $this->corrigirLote($this->gerente, $id, [$this->linha($this->outraManga, 50, true)]);

        $itens = $this->ultimoRegistro('atualizou')['linhas']['itens'];

        $this->assertSame(['retirou', 'incluiu'], array_column($itens, 'situacao'));
        $this->assertSame("Manga Tommy in natura, recebimento {$this->manga->codigo}, principal", $itens[0]['descricao']);
        $this->assertSame("Manga Tommy in natura, recebimento {$this->outraManga->codigo}, principal", $itens[1]['descricao']);
        $this->assertSame('50 kg, R$ 2,85 por kg', $itens[1]['detalhe']);
    }

    public function test_trocar_a_materia_prima_principal_aparece_como_de_sim_para_nao(): void
    {
        $id = $this->criarLote($this->gerente, [$this->linha($this->manga, 50, true), $this->linha($this->acido, 0.5)]);
        $this->corrigirLote($this->gerente, $id, [$this->linha($this->manga, 50), $this->linha($this->acido, 0.5, true)]);

        $itens = $this->ultimoRegistro('atualizou')['linhas']['itens'];

        $this->assertSame(['alterou', 'alterou'], array_column($itens, 'situacao'));
        $this->assertSame([['rotulo' => 'Principal', 'de' => 'sim', 'para' => 'não']], $itens[0]['mudancas']);
        $this->assertSame([['rotulo' => 'Principal', 'de' => 'não', 'para' => 'sim']], $itens[1]['mudancas']);
    }

    public function test_as_mesmas_linhas_em_outra_ordem_nao_acusam_mudanca(): void
    {
        $id = $this->criarLote($this->gerente, [$this->linha($this->manga, 50, true), $this->linha($this->acido, 0.5)]);
        $this->corrigirLote($this->gerente, $id, [$this->linha($this->acido, 0.5), $this->linha($this->manga, 50, true)]);

        $registro = $this->ultimoRegistro('atualizou');

        $this->assertSame([], $registro['alteracoes']);
        $this->assertSame([], $registro['linhas']['itens']);
    }

    public function test_excluir_lote_guarda_as_linhas_que_ele_tinha(): void
    {
        $id = $this->criarLote($this->gerente, [$this->linha($this->manga, 50, true)]);

        $this->actingAs($this->gerente, 'sanctum')->deleteJson("/api/lotes/{$id}")->assertNoContent();

        $guardado = AuditLog::where('entidade', 'Lote')->where('acao', 'excluiu')->sole();
        $this->assertSame('50.0000', $guardado->dados_anteriores['materias_primas'][0]['quantidade_utilizada']);

        $linhas = $this->ultimoRegistro('excluiu')['linhas'];
        $this->assertSame('Matérias-primas consumidas', $linhas['titulo']);
        $this->assertSame([null], array_column($linhas['itens'], 'situacao'));
        $this->assertSame('50 kg, R$ 2,85 por kg', $linhas['itens'][0]['detalhe']);
    }

    public function test_correcao_do_funcionario_no_mesmo_dia_tambem_guarda_as_linhas(): void
    {
        $funcionario = User::factory()->funcionario()->create();

        $id = $this->criarLote($funcionario, [$this->linha($this->manga, 50, true)]);
        $this->corrigirLote($funcionario, $id, [$this->linha($this->manga, 60, true)]);

        $guardado = AuditLog::where('entidade', 'Lote')->where('acao', 'atualizou')->sole();
        $this->assertSame($funcionario->id, $guardado->user_id);
        $this->assertSame('50.0000', $guardado->dados_anteriores['materias_primas'][0]['quantidade_utilizada']);
        $this->assertSame('60.0000', $guardado->dados_novos['materias_primas'][0]['quantidade_utilizada']);
    }

    public function test_criar_expedicao_guarda_os_lotes_expedidos(): void
    {
        $lote = $this->loteProduzido();

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/expedicoes', $this->dadosDaExpedicao([['lote_id' => $lote->id, 'quantidade' => 20]]))
            ->assertCreated();

        $itens = AuditLog::where('entidade', 'Expedicao')->where('acao', 'criou')->sole()->dados_novos['itens'];
        $this->assertMesmosValores([[
            'lote_id' => $lote->id,
            'lote' => $lote->codigo_lote,
            'produto' => 'Polpa de Manga',
            'quantidade' => '20.0000',
            'unidade' => 'kg',
        ]], $itens);

        $linhas = $this->ultimoRegistro('criou')['linhas'];
        $this->assertSame('Lotes expedidos', $linhas['titulo']);
        $this->assertSame("{$lote->codigo_lote}, Polpa de Manga", $linhas['itens'][0]['descricao']);
        $this->assertSame('20 kg', $linhas['itens'][0]['detalhe']);
    }

    public function test_corrigir_a_quantidade_expedida_mostra_de_e_para(): void
    {
        $lote = $this->loteProduzido();
        $id = $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/expedicoes', $this->dadosDaExpedicao([['lote_id' => $lote->id, 'quantidade' => 20]]))
            ->json('data.id');

        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/expedicoes/{$id}", $this->dadosDaExpedicao([['lote_id' => $lote->id, 'quantidade' => 25]]))
            ->assertOk();

        $registro = $this->ultimoRegistro('atualizou');
        $this->assertSame([], $registro['alteracoes']);
        $this->assertSame([[
            'situacao' => 'alterou',
            'descricao' => "{$lote->codigo_lote}, Polpa de Manga",
            'detalhe' => null,
            'mudancas' => [['rotulo' => 'Quantidade', 'de' => '20 kg', 'para' => '25 kg']],
        ]], $registro['linhas']['itens']);
    }

    public function test_trocar_o_lote_expedido_mostra_o_que_saiu_e_o_que_entrou(): void
    {
        $primeiro = $this->loteProduzido();
        $segundo = $this->loteProduzido();
        $id = $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/expedicoes', $this->dadosDaExpedicao([['lote_id' => $primeiro->id, 'quantidade' => 20]]))
            ->json('data.id');

        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/expedicoes/{$id}", $this->dadosDaExpedicao([['lote_id' => $segundo->id, 'quantidade' => 20]]))
            ->assertOk();

        $itens = $this->ultimoRegistro('atualizou')['linhas']['itens'];
        $this->assertSame(['retirou', 'incluiu'], array_column($itens, 'situacao'));
        $this->assertSame("{$primeiro->codigo_lote}, Polpa de Manga", $itens[0]['descricao']);
        $this->assertSame("{$segundo->codigo_lote}, Polpa de Manga", $itens[1]['descricao']);
    }

    public function test_excluir_expedicao_guarda_os_lotes_que_ela_tinha(): void
    {
        $lote = $this->loteProduzido();
        $id = $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/expedicoes', $this->dadosDaExpedicao([['lote_id' => $lote->id, 'quantidade' => 20]]))
            ->json('data.id');

        $this->actingAs($this->gerente, 'sanctum')->deleteJson("/api/expedicoes/{$id}")->assertNoContent();

        $guardado = AuditLog::where('entidade', 'Expedicao')->where('acao', 'excluiu')->sole();
        $this->assertSame('20.0000', $guardado->dados_anteriores['itens'][0]['quantidade']);
        $this->assertSame('Lotes expedidos', $this->ultimoRegistro('excluiu')['linhas']['titulo']);
    }

    public function test_registro_antigo_sem_linhas_continua_aparecendo_sem_erro(): void
    {
        foreach (['criou' => [null, ['quantidade_produzida' => '30.0000']], 'atualizou' => [['quantidade_produzida' => '30.0000'], ['quantidade_produzida' => '31.0000']], 'excluiu' => [['quantidade_produzida' => '31.0000'], null]] as $acao => [$antes, $depois]) {
            AuditLog::create([
                'empresa_id' => $this->gerente->empresa_id,
                'user_id' => $this->gerente->id,
                'acao' => $acao,
                'entidade' => 'Lote',
                'entidade_id' => 99,
                'dados_anteriores' => $antes,
                'dados_novos' => $depois,
                'ip' => '127.0.0.1',
                'created_at' => now(),
            ]);
        }

        $registros = $this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria')->assertOk()->json('data');

        $this->assertCount(3, $registros);
        $this->assertSame([null, null, null], array_column($registros, 'linhas'));
        $this->assertSame('quantidade_produzida', $registros[1]['alteracoes'][0]['campo']);
    }

    public function test_quem_nao_ve_custos_nao_recebe_nenhum_preco_da_auditoria(): void
    {
        $id = $this->criarLote($this->gerente, [$this->linha($this->manga, 50, true)]);
        $this->manga->update(['custo_unitario' => 3.10]);
        $this->corrigirLote($this->gerente, $id, [$this->linha($this->manga, 50, true)]);

        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/recebimentos', [
            'materia_prima_id' => $this->acido->materia_prima_id,
            'numero_lote' => 'AC-0002',
            'procedencia' => 'Distribuidora Insumos Norte',
            'quantidade_recebida' => 10,
            'custo_unitario' => 17.5,
        ])->assertCreated();
        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/materias-primas', [
            'nome' => 'Acucar cristal',
            'unidade_medida' => 'kg',
            'custo_unitario_referencia' => 4.2,
        ])->assertCreated();

        $correcao = $this->ultimoRegistro('atualizou');
        $this->assertSame([[
            'situacao' => 'alterou',
            'descricao' => "Manga Tommy in natura, recebimento {$this->manga->codigo}, principal",
            'detalhe' => null,
            'mudancas' => [['rotulo' => 'Preço por unidade', 'de' => 'R$ 2,85', 'para' => 'R$ 3,10']],
        ]], $correcao['linhas']['itens']);

        config(['permissoes.custos.ver' => [Role::Administrador]]);
        $this->assertFalse($this->gerente->fresh()->can('ver-custos'));

        $resposta = $this->actingAs($this->gerente->fresh(), 'sanctum')->getJson('/api/auditoria')->assertOk();

        $this->assertStringNotContainsString('custo_', $resposta->getContent());
        $this->assertStringNotContainsString('R$', $resposta->getContent());
        $correcaoSemCusto = collect($resposta->json('data'))->firstWhere('acao', 'atualizou');
        $this->assertSame([], $correcaoSemCusto['linhas']['itens']);
        $criacao = collect($resposta->json('data'))->first(fn ($r) => $r['acao'] === 'criou' && $r['entidade'] === 'Lote');
        $this->assertSame('50 kg', $criacao['linhas']['itens'][0]['detalhe']);
    }

    public function test_registro_sem_linhas_responde_linhas_nulo(): void
    {
        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Caju', 'unidade_medida' => 'kg'])
            ->assertCreated();

        $this->assertNull($this->ultimoRegistro('criou')['linhas']);
    }
}
