<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Formato;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ConferenciaDeValoresTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    private User $funcionario;

    private MateriaPrima $goiaba;

    private Produto $polpa;

    private Recebimento $mangaParaLotes;

    private int $numeroDoLote = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create();
        $this->funcionario = User::factory()->funcionario()->create();
        $this->goiaba = MateriaPrima::factory()->create(['nome' => 'Goiaba in natura', 'unidade_medida' => 'kg']);
        $this->polpa = Produto::factory()->create(['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg']);
        $this->mangaParaLotes = Recebimento::factory()->create([
            'materia_prima_id' => MateriaPrima::factory()->create(['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg'])->id,
            'quantidade_recebida' => 100000,
            'custo_unitario' => 2.85,
            'data_recebimento' => Limites::hoje()->subDays(90)->toDateString(),
            'data_validade' => Limites::hoje()->addYear()->toDateString(),
        ]);
    }

    /** @param  array<string, float|int|null>  $valores */
    private function anteriores(int $quantos, array $valores = [], int $diasAtras = 30, ?int $empresaId = null): void
    {
        for ($i = 0; $i < $quantos; $i++) {
            $data = Limites::hoje()->subDays($diasAtras + $i);

            Recebimento::factory()->create([
                ...($empresaId ? ['empresa_id' => $empresaId] : []),
                'materia_prima_id' => $this->goiaba->id,
                'quantidade_recebida' => array_key_exists('quantidade', $valores) ? $valores['quantidade'] : 600,
                'custo_unitario' => $valores['preco'] ?? 2.20,
                'data_recebimento' => $data->toDateString(),
                'data_validade' => $data->copy()->addDays($valores['prazo'] ?? 40)->toDateString(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $sobrescrever
     * @return array<string, mixed>
     */
    private function recebimento(array $sobrescrever = []): array
    {
        $this->numeroDoLote++;

        return array_replace([
            'materia_prima_id' => $this->goiaba->id,
            'numero_lote' => "GO-1611-{$this->numeroDoLote}",
            'procedencia' => 'Vale do Açu',
            'quantidade_recebida' => 600,
            'custo_unitario' => 2.20,
            'data_recebimento' => Limites::hoje()->toDateString(),
            'data_validade' => Limites::hoje()->addDays(40)->toDateString(),
        ], $sobrescrever);
    }

    /** @param  array<string, mixed>  $dados */
    private function registrar(array $dados, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->gerente, 'sanctum')->postJson('/api/recebimentos', $dados);
    }

    /** @return list<string> */
    private function codigos(TestResponse $resposta): array
    {
        return array_column($resposta->json('avisos') ?? [], 'codigo');
    }

    private function aviso(TestResponse $resposta, string $codigo): array
    {
        return collect($resposta->json('avisos'))->firstWhere('codigo', $codigo) ?? [];
    }

    private function loteAnterior(float $produzido, float $consumido, int $diasAtras, ?Produto $produto = null): Lote
    {
        $lote = Lote::factory()->create([
            'produto_id' => ($produto ?? $this->polpa)->id,
            'unidade_medida' => ($produto ?? $this->polpa)->unidade_medida,
            'quantidade_produzida' => $produzido,
            'data_fabricacao' => Limites::hoje()->subDays($diasAtras)->toDateString(),
            'data_validade' => Limites::hoje()->addMonths(6)->toDateString(),
        ]);

        LoteMateriaPrima::factory()->doRecebimento($this->mangaParaLotes)->create([
            'lote_id' => $lote->id,
            'principal' => true,
            'quantidade_utilizada' => $consumido,
        ]);

        return $lote;
    }

    /**
     * @param  array<string, mixed>  $sobrescrever
     * @return array<string, mixed>
     */
    private function lote(float $produzido, float $consumido, array $sobrescrever = []): array
    {
        return array_replace([
            'produto_id' => $this->polpa->id,
            'quantidade_produzida' => $produzido,
            'data_fabricacao' => Limites::hoje()->toDateString(),
            'data_validade' => Limites::hoje()->addMonths(6)->toDateString(),
            'materias_primas' => [[
                'recebimento_id' => $this->mangaParaLotes->id,
                'principal' => true,
                'quantidade_utilizada' => $consumido,
            ]],
        ], $sobrescrever);
    }

    public function test_quantidade_muito_acima_do_costume_pergunta_e_nao_grava(): void
    {
        $this->anteriores(5);

        $resposta = $this->registrar($this->recebimento(['quantidade_recebida' => 50000]))
            ->assertStatus(422)
            ->assertJsonPath('motivo', 'conferir_valores')
            ->assertJsonPath('message', 'Confira os valores antes de salvar.');

        $this->assertSame(['quantidade_alta'], $this->codigos($resposta));
        $this->assertSame([
            'codigo' => 'quantidade_alta',
            'campo' => 'quantidade_recebida',
            'mensagem' => 'A quantidade, 50.000 kg, é cerca de 83 vezes o que costuma chegar de Goiaba in natura, '
                .'perto de 600 kg. Confira se a unidade é kg.',
        ], $this->aviso($resposta, 'quantidade_alta'));
        $this->assertDatabaseCount('recebimentos', 6);
    }

    public function test_quantidade_muito_abaixo_do_costume_pergunta(): void
    {
        $this->anteriores(5);

        $resposta = $this->registrar($this->recebimento(['quantidade_recebida' => 5]))->assertStatus(422);

        $this->assertSame(
            'A quantidade, 5 kg, é bem menor do que costuma chegar de Goiaba in natura, perto de 600 kg. '
                .'Confira se a unidade é kg e se não faltou um zero.',
            $this->aviso($resposta, 'quantidade_baixa')['mensagem'],
        );
    }

    public function test_quantidade_dentro_da_faixa_nao_pergunta(): void
    {
        $this->anteriores(5);

        $this->registrar($this->recebimento(['quantidade_recebida' => 3000]))->assertCreated();
        $this->registrar($this->recebimento(['quantidade_recebida' => 121]))->assertCreated();
    }

    public function test_preco_fora_do_costume_mostra_o_preco_de_costume_para_quem_ve_custos(): void
    {
        $this->anteriores(5);

        $alto = $this->registrar($this->recebimento(['custo_unitario' => 1320]))->assertStatus(422);
        $baixo = $this->registrar($this->recebimento(['custo_unitario' => 0.022]))->assertStatus(422);

        $this->assertSame(
            'O preço, R$ 1.320,00 por kg, é cerca de 600 vezes o de costume para Goiaba in natura, R$ 2,20. '
                .'Confira se não digitou o total da nota.',
            $this->aviso($alto, 'preco_alto')['mensagem'],
        );
        $this->assertSame('custo_unitario', $this->aviso($alto, 'preco_alto')['campo']);
        $this->assertSame(
            'O preço, R$ 0,022 por kg, é bem menor que o de costume para Goiaba in natura, R$ 2,20. '
                .'Confira se a vírgula está no lugar certo.',
            $this->aviso($baixo, 'preco_baixo')['mensagem'],
        );
        $this->registrar($this->recebimento(['custo_unitario' => 6.5]))->assertCreated();
        $this->registrar($this->recebimento(['custo_unitario' => 0.75]))->assertCreated();
    }

    public function test_funcionario_recebe_a_mensagem_de_preco_sem_valores_em_dinheiro(): void
    {
        $this->anteriores(5);

        $alto = $this->registrar($this->recebimento(['custo_unitario' => 1320]), $this->funcionario)->assertStatus(422);
        $baixo = $this->registrar($this->recebimento(['custo_unitario' => 0.022]), $this->funcionario)->assertStatus(422);

        $this->assertSame(
            'O preço está muito acima do que costuma ser pago por Goiaba in natura. '
                .'Confira se digitou o preço por kg, e não o total da nota.',
            $this->aviso($alto, 'preco_alto')['mensagem'],
        );
        $this->assertSame(
            'O preço está muito abaixo do que costuma ser pago por Goiaba in natura. '
                .'Confira se digitou o preço por kg e se a vírgula está no lugar certo.',
            $this->aviso($baixo, 'preco_baixo')['mensagem'],
        );
        $this->assertStringNotContainsString('R$', $alto->getContent().$baixo->getContent());
    }

    public function test_prazo_de_validade_fora_do_costume_pergunta(): void
    {
        $this->anteriores(5);
        $hoje = Limites::hoje();

        $longa = $this->registrar($this->recebimento(['data_validade' => $hoje->copy()->addDays(389)->toDateString()]))
            ->assertStatus(422);
        $curta = $this->registrar($this->recebimento(['data_validade' => $hoje->copy()->addDays(2)->toDateString()]))
            ->assertStatus(422);

        $this->assertSame(
            'A validade, '.Formato::data($hoje->copy()->addDays(389)).', fica 389 dias depois do recebimento, '
                .'cerca de 10 vezes o prazo de costume para Goiaba in natura, perto de 40 dias. Confira o ano da validade.',
            $this->aviso($longa, 'validade_longa')['mensagem'],
        );
        $this->assertSame('data_validade', $this->aviso($longa, 'validade_longa')['campo']);
        $this->assertSame(
            'A validade, '.Formato::data($hoje->copy()->addDays(2)).', fica 2 dias depois do recebimento, '
                .'bem menos que o prazo de costume para Goiaba in natura, perto de 40 dias. Confira a data da validade.',
            $this->aviso($curta, 'validade_curta')['mensagem'],
        );
        $this->registrar($this->recebimento(['data_validade' => $hoje->copy()->addDays(110)->toDateString()]))->assertCreated();
    }

    public function test_com_menos_de_tres_anteriores_nao_pergunta(): void
    {
        $this->anteriores(2);

        $this->registrar($this->recebimento([
            'quantidade_recebida' => 50000,
            'custo_unitario' => 1320,
            'data_validade' => Limites::hoje()->addDays(389)->toDateString(),
        ]))->assertCreated();
    }

    public function test_campo_vazio_nao_e_comparado(): void
    {
        $this->anteriores(5);

        $this->registrar($this->recebimento(['quantidade_recebida' => null, 'data_validade' => null]))->assertCreated();
    }

    public function test_anteriores_sem_quantidade_nao_entram_no_historico(): void
    {
        $this->anteriores(2);
        $this->anteriores(3, ['quantidade' => null], 60);

        $this->registrar($this->recebimento(['quantidade_recebida' => 50000]))->assertCreated();
    }

    public function test_historico_de_outra_empresa_nao_conta(): void
    {
        $outra = Empresa::factory()->create();
        $this->anteriores(5, [], 30, $outra->id);

        $this->registrar($this->recebimento(['quantidade_recebida' => 50000]))->assertCreated();
    }

    public function test_registro_retroativo_usa_so_o_historico_anterior_a_ele(): void
    {
        $this->anteriores(3, ['quantidade' => 600], 60);
        $this->anteriores(3, ['quantidade' => 50000], 5);

        $hoje = $this->registrar($this->recebimento(['quantidade_recebida' => 600]))->assertStatus(422);
        $this->assertSame(['quantidade_baixa'], $this->codigos($hoje));

        $this->registrar($this->recebimento([
            'quantidade_recebida' => 600,
            'data_recebimento' => Limites::hoje()->subDays(30)->toDateString(),
            'data_validade' => Limites::hoje()->subDays(30)->addDays(40)->toDateString(),
        ]))->assertCreated();
    }

    public function test_na_correcao_o_registro_nao_e_comparado_com_ele_mesmo(): void
    {
        $this->anteriores(2);
        $proprio = Recebimento::factory()->create([
            'materia_prima_id' => $this->goiaba->id,
            'quantidade_recebida' => 600,
            'custo_unitario' => 2.20,
            'data_recebimento' => Limites::hoje()->subDays(1)->toDateString(),
            'data_validade' => Limites::hoje()->addDays(39)->toDateString(),
        ]);

        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/recebimentos/{$proprio->id}", $this->dadosDe($proprio, ['quantidade_recebida' => 50000]))
            ->assertOk();
    }

    public function test_na_correcao_so_confere_o_valor_que_mudou(): void
    {
        $this->anteriores(5);
        $fora = Recebimento::factory()->create([
            'materia_prima_id' => $this->goiaba->id,
            'quantidade_recebida' => 50000,
            'custo_unitario' => 2.20,
            'data_recebimento' => Limites::hoje()->subDays(1)->toDateString(),
            'data_validade' => Limites::hoje()->addDays(39)->toDateString(),
        ]);

        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/recebimentos/{$fora->id}", $this->dadosDe($fora, ['procedencia' => 'Sítio Novo']))
            ->assertOk();

        $resposta = $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/recebimentos/{$fora->id}", $this->dadosDe($fora, ['quantidade_recebida' => 60000]))
            ->assertStatus(422);
        $this->assertSame(['quantidade_alta'], $this->codigos($resposta));
        $this->assertEquals(50000, $fora->fresh()->quantidade_recebida);
    }

    public function test_na_correcao_do_funcionario_sem_preco_nao_ha_regra_de_preco(): void
    {
        $this->anteriores(5);
        $id = $this->registrar($this->recebimento(), $this->funcionario)->assertCreated()->json('data.id');
        $proprio = Recebimento::findOrFail($id);

        $this->actingAs($this->funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$id}", $this->dadosDe($proprio, ['custo_unitario' => 1320, 'procedencia' => 'Sítio Novo']))
            ->assertOk();

        $this->assertEquals(2.20, $proprio->fresh()->custo_unitario);
    }

    public function test_confirmacao_grava_e_fica_na_auditoria(): void
    {
        $this->anteriores(5);
        $dados = $this->recebimento(['quantidade_recebida' => 50000, 'custo_unitario' => 1320]);

        $pergunta = $this->registrar($dados)->assertStatus(422);
        $this->assertSame(['quantidade_alta', 'preco_alto'], $this->codigos($pergunta));

        $id = $this->registrar([...$dados, 'avisos_confirmados' => ['quantidade_alta', 'preco_alto']])
            ->assertCreated()
            ->json('data.id');

        $registro = AuditLog::query()->where('entidade', 'Recebimento')->where('entidade_id', $id)->where('acao', 'criou')->sole();
        $this->assertEquals([
            ['codigo' => 'quantidade_alta', 'campo' => 'quantidade_recebida', 'valor' => 50000, 'costume' => 600, 'unidade' => 'kg'],
            ['codigo' => 'preco_alto', 'campo' => 'custo_unitario', 'valor' => 1320, 'costume' => 2.2, 'unidade' => 'kg'],
        ], $registro->dados_novos['conferencia']);
        $this->assertSame($this->gerente->id, $registro->user_id);
        $this->assertArrayNotHasKey('avisos_confirmados', $registro->dados_novos);

        $evento = collect($this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria?entidade=Recebimento')->assertOk()->json('data'))
            ->firstWhere('entidade_id', $id);
        $this->assertSame([
            'titulo' => 'Valores fora do costume, confirmados',
            'itens' => [
                ['rotulo' => 'Quantidade recebida', 'texto' => '50.000 kg; o de costume é perto de 600 kg'],
                ['rotulo' => 'Preço pago por unidade', 'texto' => 'R$ 1.320,00 por kg; o de costume é perto de R$ 2,20'],
            ],
        ], $evento['conferencia']);
        $this->assertNotContains('conferencia', array_column($evento['alteracoes'], 'campo'));
    }

    public function test_quem_nao_ve_custos_le_a_confirmacao_de_preco_sem_valores(): void
    {
        $this->anteriores(5);
        $dados = $this->recebimento(['custo_unitario' => 1320, 'avisos_confirmados' => ['preco_alto']]);
        $id = $this->registrar($dados)->assertCreated()->json('data.id');

        config(['permissoes.custos.ver' => [Role::Administrador]]);
        $resposta = $this->actingAs($this->gerente->fresh(), 'sanctum')->getJson('/api/auditoria?entidade=Recebimento')->assertOk();

        $evento = collect($resposta->json('data'))->firstWhere('entidade_id', $id);
        $this->assertSame([['rotulo' => 'Preço pago por unidade', 'texto' => 'fora do costume']], $evento['conferencia']['itens']);
        $this->assertStringNotContainsString('R$', $resposta->getContent());
        $this->assertStringNotContainsString('custo_', $resposta->getContent());
    }

    public function test_aviso_novo_pergunta_de_novo(): void
    {
        $this->anteriores(5);

        $primeira = $this->registrar($this->recebimento(['quantidade_recebida' => 50000]))->assertStatus(422);
        $this->assertSame(['quantidade_alta'], $this->codigos($primeira));

        $segunda = $this->registrar($this->recebimento([
            'quantidade_recebida' => 5,
            'avisos_confirmados' => ['quantidade_alta'],
        ]))->assertStatus(422);

        $this->assertSame(['quantidade_baixa'], $this->codigos($segunda));
        $this->assertDatabaseCount('recebimentos', 6);
    }

    public function test_todos_os_avisos_atuais_precisam_estar_confirmados(): void
    {
        $this->anteriores(5);
        $dados = $this->recebimento(['quantidade_recebida' => 50000, 'custo_unitario' => 1320]);

        $resposta = $this->registrar([...$dados, 'avisos_confirmados' => ['quantidade_alta']])->assertStatus(422);

        $this->assertSame(['quantidade_alta', 'preco_alto'], $this->codigos($resposta));
        $this->assertDatabaseCount('recebimentos', 6);
    }

    public function test_os_fatores_vem_da_configuracao(): void
    {
        $this->anteriores(5);
        config(['conferencia.fatores.quantidade' => 100]);

        $this->registrar($this->recebimento(['quantidade_recebida' => 50000]))->assertCreated();
    }

    public function test_rendimento_fora_do_costume_pergunta(): void
    {
        foreach (range(1, 5) as $dias) {
            $this->loteAnterior(61, 100, $dias * 3);
        }

        $alto = $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $this->lote(597, 100))->assertStatus(422);
        $baixo = $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $this->lote(6, 100))->assertStatus(422);

        $this->assertSame([
            'codigo' => 'rendimento_alto',
            'campo' => 'quantidade_produzida',
            'mensagem' => 'O rendimento, 597%, é cerca de 10 vezes o de costume para Polpa de Manga, perto de 61%. '
                .'Confira se a quantidade produzida não ganhou um zero a mais e se a matéria-prima principal está certa.',
        ], $this->aviso($alto, 'rendimento_alto'));
        $this->assertSame(
            'O rendimento, 6%, é bem menor que o de costume para Polpa de Manga, perto de 61%. '
                .'Confira a quantidade produzida e o consumo da matéria-prima principal.',
            $this->aviso($baixo, 'rendimento_baixo')['mensagem'],
        );
        $this->assertSame(5, Lote::count());

        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $this->lote(100, 100))->assertCreated();
        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $this->lote(31, 100))->assertCreated();
    }

    public function test_rendimento_com_unidades_que_nao_se_comparam_nao_e_comparado(): void
    {
        $caixas = Produto::factory()->create(['nome' => 'Polpa em caixas', 'unidade_medida' => 'cx']);
        foreach (range(1, 5) as $dias) {
            $this->loteAnterior(61, 100, $dias * 3, $caixas);
        }

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/lotes', $this->lote(5970, 100, ['produto_id' => $caixas->id]))
            ->assertCreated();
    }

    public function test_lote_excluido_nao_conta_no_historico(): void
    {
        $this->loteAnterior(61, 100, 3);
        $this->loteAnterior(61, 100, 6);
        $this->loteAnterior(61, 100, 9)->delete();

        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $this->lote(597, 100))->assertCreated();
    }

    public function test_lote_confirmado_grava_e_fica_na_auditoria(): void
    {
        foreach (range(1, 5) as $dias) {
            $this->loteAnterior(61, 100, $dias * 3);
        }

        $id = $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/lotes', [...$this->lote(597, 100), 'avisos_confirmados' => ['rendimento_alto']])
            ->assertCreated()
            ->json('data.id');

        $registro = AuditLog::query()->where('entidade', 'Lote')->where('entidade_id', $id)->where('acao', 'criou')->sole();
        $this->assertEquals(
            [['codigo' => 'rendimento_alto', 'campo' => 'quantidade_produzida', 'valor' => 597, 'costume' => 61, 'unidade' => '%']],
            $registro->dados_novos['conferencia'],
        );

        $evento = collect($this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria?entidade=Lote')->assertOk()->json('data'))
            ->firstWhere('entidade_id', $id);
        $this->assertSame(
            [['rotulo' => 'Rendimento', 'texto' => '597%; o de costume é perto de 61%']],
            $evento['conferencia']['itens'],
        );
    }

    public function test_na_correcao_do_lote_ele_nao_e_comparado_consigo(): void
    {
        $this->loteAnterior(61, 100, 6);
        $this->loteAnterior(61, 100, 9);
        $id = $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $this->lote(61, 100))->assertCreated()->json('data.id');

        $this->actingAs($this->gerente, 'sanctum')
            ->putJson("/api/lotes/{$id}", $this->lote(597, 100))
            ->assertOk();
    }

    public function test_registro_sem_aviso_nao_ganha_conferencia_na_auditoria(): void
    {
        $this->anteriores(5);
        $id = $this->registrar($this->recebimento())->assertCreated()->json('data.id');

        $registro = AuditLog::query()->where('entidade', 'Recebimento')->where('entidade_id', $id)->sole();
        $this->assertArrayNotHasKey('conferencia', $registro->dados_novos);
        $evento = collect($this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria?entidade=Recebimento')->json('data'))
            ->firstWhere('entidade_id', $id);
        $this->assertNull($evento['conferencia']);
    }

    /**
     * @param  array<string, mixed>  $sobrescrever
     * @return array<string, mixed>
     */
    private function dadosDe(Recebimento $recebimento, array $sobrescrever = []): array
    {
        return array_replace([
            'materia_prima_id' => $recebimento->materia_prima_id,
            'numero_lote' => $recebimento->numero_lote,
            'procedencia' => $recebimento->procedencia,
            'quantidade_recebida' => $recebimento->quantidade_recebida,
            'custo_unitario' => $recebimento->custo_unitario,
            'data_recebimento' => $recebimento->data_recebimento?->toDateString(),
            'data_validade' => $recebimento->data_validade?->toDateString(),
        ], $sobrescrever);
    }
}
