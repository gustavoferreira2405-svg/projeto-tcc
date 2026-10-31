<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Cliente;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NiveisDeAcessoTest extends TestCase
{
    use RefreshDatabase;

    private const TODOS = ['funcionario', 'gerente', 'administrador'];

    private const GESTAO = ['gerente', 'administrador'];

    private const ADMINISTRACAO = ['administrador'];

    private const MENSAGEM_CORRECAO = 'Este registro não pode mais ser alterado por você. Peça a correção ao gerente.';

    /** @var array<string, int|string> */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();

        $registrante = User::factory()->gerente()->create();
        $produto = Produto::factory()->create();
        $materiaPrima = MateriaPrima::factory()->create();
        $fornecedor = Fornecedor::factory()->create();
        $cliente = Cliente::factory()->create();
        $tresDiasAtras = now()->subDays(3);

        $recebimento = Recebimento::factory()->create([
            'materia_prima_id' => $materiaPrima->id,
            'fornecedor_id' => $fornecedor->id,
            'user_id' => $registrante->id,
            'created_at' => $tresDiasAtras,
        ]);
        $lote = Lote::factory()->create(['produto_id' => $produto->id, 'user_id' => $registrante->id, 'created_at' => $tresDiasAtras]);
        $expedicao = Expedicao::factory()->create(['cliente_id' => $cliente->id, 'user_id' => $registrante->id, 'created_at' => $tresDiasAtras]);

        $this->ids = [
            'produto' => $produto->id,
            'materia_prima' => $materiaPrima->id,
            'fornecedor' => $fornecedor->id,
            'cliente' => $cliente->id,
            'produto_livre' => Produto::factory()->create()->id,
            'materia_prima_livre' => MateriaPrima::factory()->create()->id,
            'fornecedor_livre' => Fornecedor::factory()->create()->id,
            'cliente_livre' => Cliente::factory()->create()->id,
            'recebimento' => $recebimento->id,
            'lote' => $lote->id,
            'codigo_lote' => $lote->codigo_lote,
            'expedicao' => $expedicao->id,
            'usuario' => User::factory()->funcionario()->create()->id,
            'hoje' => Limites::hoje()->toDateString(),
        ];
    }

    /** @return iterable<string, array{string, string, string, int}> */
    public static function matriz(): iterable
    {
        $casos = [
            ['GET', '/api/auth/me', self::TODOS, 200],
            ['GET', '/api/inicio', self::TODOS, 200],
            ['GET', '/api/opcoes', self::TODOS, 200],
            ['GET', '/api/empresa', self::TODOS, 200],
            ['PUT', '/api/empresa', self::ADMINISTRACAO, 422],

            ['GET', '/api/usuarios', self::ADMINISTRACAO, 200],
            ['POST', '/api/usuarios', self::ADMINISTRACAO, 422],
            ['GET', '/api/usuarios/{usuario}', self::ADMINISTRACAO, 200],
            ['PUT', '/api/usuarios/{usuario}', self::ADMINISTRACAO, 422],
            ['DELETE', '/api/usuarios/{usuario}', self::ADMINISTRACAO, 200],
            ['GET', '/api/auditoria', self::GESTAO, 200],

            ['GET', '/api/recebimentos', self::TODOS, 200],
            ['GET', '/api/recebimentos/{recebimento}', self::TODOS, 200],
            ['POST', '/api/recebimentos', self::TODOS, 422],
            ['PUT', '/api/recebimentos/{recebimento}', self::GESTAO, 422],
            ['DELETE', '/api/recebimentos/{recebimento}', self::GESTAO, 204],
            ['POST', '/api/recebimentos/nfe/leitura', self::TODOS, 422],
            ['POST', '/api/recebimentos/nfe', self::TODOS, 422],

            ['GET', '/api/lotes', self::TODOS, 200],
            ['GET', '/api/lotes/{lote}', self::TODOS, 200],
            ['GET', '/api/lotes/proximo-codigo?produto_id={produto}&data_fabricacao={hoje}', self::TODOS, 200],
            ['POST', '/api/lotes', self::TODOS, 422],
            ['PUT', '/api/lotes/{lote}', self::GESTAO, 422],
            ['DELETE', '/api/lotes/{lote}', self::GESTAO, 204],

            ['GET', '/api/expedicoes', self::TODOS, 200],
            ['GET', '/api/expedicoes/{expedicao}', self::TODOS, 200],
            ['POST', '/api/expedicoes', self::TODOS, 422],
            ['PUT', '/api/expedicoes/{expedicao}', self::GESTAO, 422],
            ['DELETE', '/api/expedicoes/{expedicao}', self::GESTAO, 204],

            ['GET', '/api/estoque', self::TODOS, 200],
            ['GET', '/api/estoque/lotes', self::TODOS, 200],
            ['GET', '/api/estoque/produtos', self::TODOS, 200],
            ['GET', '/api/estoque/alertas', self::TODOS, 200],

            ['GET', '/api/rastreabilidade/lote/{codigo_lote}', self::TODOS, 200],
            ['GET', '/api/rastreabilidade/lote/{codigo_lote}/pdf', self::TODOS, 200],
            ['GET', '/api/rastreabilidade/cliente/{cliente}', self::TODOS, 200],
            ['GET', '/api/rastreabilidade/jusante?recebimento_id={recebimento}', self::TODOS, 200],
            ['GET', '/api/rastreabilidade/busca', self::TODOS, 200],

            ['GET', '/api/custos', self::GESTAO, 200],
            ['GET', '/api/custos/lote/{lote}', self::GESTAO, 200],
            ['GET', '/api/indicadores', self::GESTAO, 200],
            ['GET', '/api/indicadores/series', self::GESTAO, 200],
            ['GET', '/api/indicadores/comparativo', self::GESTAO, 200],
            ['GET', '/api/relatorios/producao', self::GESTAO, 200],
            ['GET', '/api/relatorios/custos', self::GESTAO, 200],
            ['GET', '/api/relatorios/periodo/pdf', self::GESTAO, 200],

            ['GET', '/api/produtos/opcoes?busca=polpa', self::TODOS, 200],
            ['GET', '/api/materias-primas/opcoes?busca=a', self::TODOS, 200],
            ['GET', '/api/fornecedores/opcoes', self::TODOS, 200],
            ['GET', '/api/clientes/opcoes?ativos=1', self::TODOS, 200],
            ['GET', '/api/recebimentos/opcoes?com_saldo=1', self::TODOS, 200],
            ['GET', '/api/lotes/opcoes?com_saldo=1&validos_em={hoje}', self::TODOS, 200],
        ];

        foreach (['produtos' => 'produto', 'materias-primas' => 'materia_prima', 'fornecedores' => 'fornecedor', 'clientes' => 'cliente'] as $caminho => $chave) {
            $casos[] = ['GET', "/api/{$caminho}", self::TODOS, 200];
            $casos[] = ['GET', "/api/{$caminho}/{{$chave}}", self::TODOS, 200];
            $casos[] = ['POST', "/api/{$caminho}", self::GESTAO, 422];
            $casos[] = ['PUT', "/api/{$caminho}/{{$chave}}", self::GESTAO, 422];
            $casos[] = ['DELETE', "/api/{$caminho}/{{$chave}_livre}", self::GESTAO, 204];
        }

        foreach (self::TODOS as $nivel) {
            foreach ($casos as [$metodo, $rota, $permitidos, $status]) {
                yield "{$nivel} {$metodo} {$rota}" => [$nivel, $metodo, $rota, in_array($nivel, $permitidos, true) ? $status : 403];
            }
        }
    }

    #[DataProvider('matriz')]
    public function test_matriz_de_permissoes(string $nivel, string $metodo, string $rota, int $esperado): void
    {
        $usuario = User::factory()->create();
        $usuario->forceFill(['role' => Role::from($nivel)])->save();

        $url = preg_replace_callback('/\{(\w+)\}/', fn (array $m) => (string) $this->ids[$m[1]], $rota);

        $this->actingAs($usuario, 'sanctum')->json($metodo, $url)->assertStatus($esperado);
    }

    public function test_funcionario_nao_muda_o_proprio_nivel_nem_o_de_outra_pessoa(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $outro = User::factory()->funcionario()->create();
        $dados = ['name' => 'Tentativa', 'email' => 'tentativa@exemplo.com.br', 'role' => 'administrador'];

        $this->actingAs($funcionario, 'sanctum')->putJson("/api/usuarios/{$funcionario->id}", $dados)->assertForbidden();
        $this->actingAs($funcionario, 'sanctum')->putJson("/api/usuarios/{$outro->id}", $dados)->assertForbidden();

        $this->actingAs($funcionario, 'sanctum')
            ->putJson('/api/auth/perfil', ['nome' => 'Eu Mesmo', 'email' => $funcionario->email, 'role' => 'administrador', 'ativo' => false])
            ->assertOk()
            ->assertJsonPath('data.nivel', 'funcionario');

        $this->assertSame(Role::Funcionario, $funcionario->fresh()->role);
        $this->assertSame(Role::Funcionario, $outro->fresh()->role);
        $this->assertTrue($funcionario->fresh()->ativo);
    }

    /** @return array<string, mixed> */
    private function dadosDeEntrada(Recebimento $recebimento, array $sobrescrever = []): array
    {
        return array_replace([
            'materia_prima_id' => $recebimento->materia_prima_id,
            'numero_lote' => $recebimento->numero_lote,
            'fornecedor_id' => $recebimento->fornecedor_id,
            'procedencia' => 'Fazenda Santa Rita',
            'quantidade_recebida' => 500,
            'custo_unitario' => 3.5,
            'data_recebimento' => Limites::hoje()->toDateString(),
        ], $sobrescrever);
    }

    public function test_funcionario_corrige_a_propria_entrada_do_dia_ainda_nao_usada(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $entrada = Recebimento::factory()->create(['user_id' => $funcionario->id]);

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$entrada->id}", $this->dadosDeEntrada($entrada, ['procedencia' => 'Sítio Boa Esperança']))
            ->assertOk()
            ->assertJsonPath('data.procedencia', 'Sítio Boa Esperança');
    }

    public function test_funcionario_nao_corrige_entrada_de_outra_pessoa_de_outro_dia_ou_ja_usada(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $deOutraPessoa = Recebimento::factory()->create();
        $deOntem = Recebimento::factory()->create(['user_id' => $funcionario->id, 'created_at' => now()->subDay()]);
        $jaUsada = Recebimento::factory()->create(['user_id' => $funcionario->id]);
        LoteMateriaPrima::factory()->create(['recebimento_id' => $jaUsada->id]);

        foreach ([$deOutraPessoa, $deOntem, $jaUsada] as $entrada) {
            $this->actingAs($funcionario, 'sanctum')
                ->putJson("/api/recebimentos/{$entrada->id}", $this->dadosDeEntrada($entrada))
                ->assertForbidden()
                ->assertJsonPath('message', self::MENSAGEM_CORRECAO);
        }
    }

    public function test_o_dia_da_correcao_segue_o_horario_de_sao_paulo(): void
    {
        $this->travelTo(now('America/Sao_Paulo')->setTime(22, 30)->utc());

        $funcionario = User::factory()->funcionario()->create();
        $entrada = Recebimento::factory()->create(['user_id' => $funcionario->id, 'created_at' => now()->subHours(2)]);

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$entrada->id}", $this->dadosDeEntrada($entrada))
            ->assertOk();

        $this->travelTo(now('America/Sao_Paulo')->addDay()->setTime(0, 30)->utc());

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$entrada->id}", $this->dadosDeEntrada($entrada))
            ->assertForbidden();
    }

    public function test_prazo_de_correcao_vem_da_configuracao(): void
    {
        config(['acesso.correcao_prazo_dias' => 1]);

        $funcionario = User::factory()->funcionario()->create();
        $deOntem = Recebimento::factory()->create(['user_id' => $funcionario->id, 'created_at' => now()->subDay()]);

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$deOntem->id}", $this->dadosDeEntrada($deOntem))
            ->assertOk();
    }

    public function test_funcionario_nao_corrige_lote_ja_expedido_nem_lote_de_outra_pessoa(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $proprioLivre = Lote::factory()->create(['user_id' => $funcionario->id]);
        $proprioExpedido = Lote::factory()->create(['user_id' => $funcionario->id]);
        ExpedicaoItem::factory()->create(['lote_id' => $proprioExpedido->id]);
        $deOutraPessoa = Lote::factory()->create();

        $this->actingAs($funcionario, 'sanctum')->putJson("/api/lotes/{$proprioLivre->id}", [])->assertStatus(422);

        foreach ([$proprioExpedido, $deOutraPessoa] as $lote) {
            $this->actingAs($funcionario, 'sanctum')
                ->putJson("/api/lotes/{$lote->id}", [])
                ->assertForbidden()
                ->assertJsonPath('message', self::MENSAGEM_CORRECAO);
        }
    }

    public function test_funcionario_nunca_exclui_nem_o_que_acabou_de_registrar(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $entrada = Recebimento::factory()->create(['user_id' => $funcionario->id]);
        $lote = Lote::factory()->create(['user_id' => $funcionario->id]);
        $saida = Expedicao::factory()->create(['user_id' => $funcionario->id]);

        $this->actingAs($funcionario, 'sanctum')->deleteJson("/api/recebimentos/{$entrada->id}")->assertForbidden();
        $this->actingAs($funcionario, 'sanctum')->deleteJson("/api/lotes/{$lote->id}")->assertForbidden();
        $this->actingAs($funcionario, 'sanctum')->deleteJson("/api/expedicoes/{$saida->id}")->assertForbidden();

        $this->assertModelExists($entrada);
        $this->assertNotSoftDeleted($lote);
        $this->assertNotSoftDeleted($saida);
    }

    public function test_campos_de_custo_nao_chegam_ao_funcionario(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $gerente = User::factory()->gerente()->create();
        $consumo = LoteMateriaPrima::factory()->create();
        $lote = $consumo->lote;
        $entrada = $consumo->recebimento;

        $entradaVista = $this->actingAs($funcionario, 'sanctum')->getJson("/api/recebimentos/{$entrada->id}")->assertOk();
        $this->assertArrayNotHasKey('custo_unitario', $entradaVista->json('data'));

        $loteVisto = $this->actingAs($funcionario, 'sanctum')->getJson("/api/lotes/{$lote->id}")->assertOk();
        $this->assertArrayNotHasKey('custos_calculados', $loteVisto->json('data'));
        $this->assertArrayNotHasKey('custo_unitario', $loteVisto->json('data.materias_primas.0'));
        $this->assertArrayNotHasKey('custo_total', $loteVisto->json('data.materias_primas.0'));

        $materiasPrimas = $this->actingAs($funcionario, 'sanctum')->getJson('/api/materias-primas')->assertOk();
        $this->assertArrayNotHasKey('custo_unitario_referencia', $materiasPrimas->json('data.0'));

        $lista = $this->actingAs($funcionario, 'sanctum')->getJson('/api/recebimentos')->assertOk();
        $this->assertStringNotContainsString('custo', $lista->getContent());

        $this->actingAs($gerente, 'sanctum')->getJson("/api/recebimentos/{$entrada->id}")
            ->assertJsonPath('data.custo_unitario', fn ($valor) => $valor !== null);
        $this->actingAs($gerente, 'sanctum')->getJson("/api/lotes/{$lote->id}")
            ->assertJsonStructure(['data' => ['custos_calculados' => ['custo_materia_prima', 'custo_unitario']]]);
    }

    public function test_inicio_nao_traz_valores_em_dinheiro(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        LoteMateriaPrima::factory()->create();
        Recebimento::factory()->create(['user_id' => $funcionario->id, 'data_validade' => Limites::hoje()->addDays(5)]);
        Lote::factory()->create(['user_id' => $funcionario->id]);

        $resposta = $this->actingAs($funcionario, 'sanctum')->getJson('/api/inicio')->assertOk();

        $resposta->assertJsonStructure(['data' => [
            'avisos' => ['materia_prima_vencendo', 'produto_vencendo', 'entradas_paradas'],
            'hoje' => ['entradas' => ['quantidade', 'por_unidade'], 'lotes', 'saidas'],
            'meus_registros',
        ]]);
        $resposta->assertJsonPath('data.hoje.entradas.quantidade', 2)
            ->assertJsonPath('data.hoje.lotes.quantidade', 2)
            ->assertJsonPath('data.hoje.saidas.quantidade', 0)
            ->assertJsonCount(2, 'data.meus_registros');

        foreach (['custo', 'valor', 'preco', 'R$'] as $termo) {
            $this->assertStringNotContainsString($termo, $resposta->getContent());
        }
    }

    public function test_inicio_mostra_entradas_paradas_ha_mais_dias_que_o_configurado(): void
    {
        config(['acesso.entrada_parada_dias' => 10]);
        $funcionario = User::factory()->funcionario()->create();
        $hoje = now('America/Sao_Paulo');
        $parada = Recebimento::factory()->create(['data_recebimento' => $hoje->copy()->subDays(15)->toDateString(), 'data_validade' => $hoje->copy()->addYear()->toDateString()]);
        $recente = Recebimento::factory()->create(['data_recebimento' => $hoje->copy()->subDays(2)->toDateString(), 'data_validade' => $hoje->copy()->addYear()->toDateString()]);

        $paradas = collect($this->actingAs($funcionario, 'sanctum')->getJson('/api/inicio')
            ->assertOk()
            ->json('data.avisos.entradas_paradas'));

        $this->assertTrue($paradas->contains('recebimento_id', $parada->id));
        $this->assertFalse($paradas->contains('recebimento_id', $recente->id));
        $this->assertSame(15, $paradas->firstWhere('recebimento_id', $parada->id)['dias_parada']);
    }

    public function test_login_indica_a_tela_inicial_de_cada_nivel(): void
    {
        foreach (['funcionario' => 'inicio', 'gerente' => 'painel', 'administrador' => 'painel'] as $nivel => $tela) {
            $usuario = User::factory()->create(['email' => "{$nivel}@exemplo.com.br", 'password' => 'senha12345']);
            $usuario->forceFill(['role' => Role::from($nivel)])->save();

            $this->postJson('/api/auth/login', ['email' => "{$nivel}@exemplo.com.br", 'password' => 'senha12345'])
                ->assertOk()
                ->assertJsonPath('usuario.nivel', $nivel)
                ->assertJsonPath('usuario.tela_inicial', $tela);
        }
    }

    public function test_token_antigo_para_de_valer_quando_o_nivel_muda(): void
    {
        $administrador = User::factory()->administrador()->create();
        $funcionario = User::factory()->funcionario()->create();
        $token = $funcionario->createToken('spa')->plainTextToken;

        $this->withToken($token)->getJson('/api/auth/me')->assertOk();
        $this->app['auth']->forgetGuards();

        $this->actingAs($administrador, 'sanctum')
            ->putJson("/api/usuarios/{$funcionario->id}", ['name' => $funcionario->name, 'email' => $funcionario->email, 'role' => 'gerente'])
            ->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_token_antigo_para_de_valer_quando_o_usuario_e_desativado(): void
    {
        $administrador = User::factory()->administrador()->create();
        $funcionario = User::factory()->funcionario()->create();
        $token = $funcionario->createToken('spa')->plainTextToken;

        $this->actingAs($administrador, 'sanctum')
            ->putJson("/api/usuarios/{$funcionario->id}", ['name' => $funcionario->name, 'email' => $funcionario->email, 'role' => 'funcionario', 'ativo' => false])
            ->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/lotes')->assertUnauthorized();
    }

    public function test_usuario_desativado_com_token_ainda_guardado_e_recusado(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $token = $funcionario->createToken('spa')->plainTextToken;
        $funcionario->forceFill(['ativo' => false])->save();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_usuario_inativo_nao_consegue_entrar(): void
    {
        User::factory()->funcionario()->inativo()->create(['email' => 'desligado@exemplo.com.br', 'password' => 'senha12345']);

        $this->postJson('/api/auth/login', ['email' => 'desligado@exemplo.com.br', 'password' => 'senha12345'])
            ->assertStatus(422)
            ->assertJsonMissingPath('token');
    }

    public function test_limite_de_tentativas_no_login_retorna_429(): void
    {
        User::factory()->create(['email' => 'alvo@exemplo.com.br', 'password' => 'senha12345']);

        for ($tentativa = 1; $tentativa <= 5; $tentativa++) {
            $this->postJson('/api/auth/login', ['email' => 'alvo@exemplo.com.br', 'password' => 'errada'])->assertStatus(422);
        }

        $this->postJson('/api/auth/login', ['email' => 'alvo@exemplo.com.br', 'password' => 'senha12345'])
            ->assertStatus(429)
            ->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Tentativas demais.'));
    }

    public function test_login_com_falha_fica_na_auditoria(): void
    {
        $usuario = User::factory()->create(['email' => 'alvo@exemplo.com.br', 'password' => 'senha12345']);

        $this->postJson('/api/auth/login', ['email' => 'alvo@exemplo.com.br', 'password' => 'errada'])->assertStatus(422);

        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $usuario->id,
            'acao' => 'login_falhou',
            'entidade' => 'User',
        ]);
    }

    public function test_o_ultimo_administrador_nao_pode_ser_removido_nem_rebaixado(): void
    {
        $administrador = User::factory()->administrador()->create();
        $outro = User::factory()->administrador()->create();

        $this->actingAs($administrador, 'sanctum')->deleteJson("/api/usuarios/{$outro->id}")->assertOk();

        $this->actingAs($administrador, 'sanctum')
            ->putJson("/api/usuarios/{$administrador->id}", ['name' => $administrador->name, 'email' => $administrador->email, 'role' => 'gerente'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');

        $this->actingAs($administrador, 'sanctum')->deleteJson("/api/usuarios/{$administrador->id}")->assertForbidden();

        $this->assertSame(Role::Administrador, $administrador->fresh()->role);
        $this->assertTrue($administrador->fresh()->ativo);
    }

    public function test_sessao_parada_alem_do_limite_de_inatividade_e_encerrada(): void
    {
        config(['acesso.inatividade_minutos' => 30]);
        $funcionario = User::factory()->funcionario()->create();
        $novo = $funcionario->createToken('spa');
        $novo->accessToken->forceFill(['last_used_at' => now()->subMinutes(31)])->save();

        $this->withToken($novo->plainTextToken)->getJson('/api/auth/me')->assertUnauthorized();

        $this->assertSame(0, $funcionario->tokens()->count());
    }

    public function test_sessao_em_uso_continua_valendo(): void
    {
        config(['acesso.inatividade_minutos' => 30]);
        $funcionario = User::factory()->funcionario()->create();
        $novo = $funcionario->createToken('spa');
        $novo->accessToken->forceFill(['last_used_at' => now()->subMinutes(29)])->save();

        $this->withToken($novo->plainTextToken)->getJson('/api/auth/me')->assertOk();
    }

    public function test_me_entrega_o_nivel_e_a_lista_de_permissoes(): void
    {
        $funcionario = User::factory()->funcionario()->create();

        $permissoes = $this->actingAs($funcionario, 'sanctum')->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.nivel', 'funcionario')
            ->assertJsonPath('data.nivel_rotulo', 'Funcionário')
            ->json('data.permissoes');

        $this->assertContains('lotes.registrar', $permissoes);
        $this->assertContains('lotes.corrigir_proprios', $permissoes);
        $this->assertNotContains('lotes.excluir', $permissoes);
        $this->assertNotContains('custos.ver', $permissoes);
        $this->assertNotContains('usuarios.gerenciar', $permissoes);

        $this->actingAs($funcionario, 'sanctum')->getJson('/api/auth/me')
            ->assertJsonPath('sessao.inatividade_minutos', (int) config('acesso.inatividade_minutos'));
    }

    public function test_funcionario_corrige_a_entrada_sem_mandar_o_custo_e_o_custo_gravado_continua(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $entrada = Recebimento::factory()->create(['user_id' => $funcionario->id, 'custo_unitario' => 4.25]);

        $dados = $this->dadosDeEntrada($entrada, ['procedencia' => 'Sítio Boa Esperança']);
        unset($dados['custo_unitario']);

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$entrada->id}", $dados)
            ->assertOk();

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$entrada->id}", [...$dados, 'custo_unitario' => ''])
            ->assertOk();

        $this->actingAs($funcionario, 'sanctum')
            ->putJson("/api/recebimentos/{$entrada->id}", [...$dados, 'custo_unitario' => 0.01])
            ->assertOk();

        $this->assertEquals(4.25, (float) $entrada->fresh()->custo_unitario);
    }
}
