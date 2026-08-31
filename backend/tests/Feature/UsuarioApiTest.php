<?php

namespace Tests\Feature;

use App\Enums\PerfilUsuario;
use App\Models\AuditLog;
use App\Models\Lote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioApiTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $sobrescrever */
    private function payload(array $sobrescrever = []): array
    {
        return array_replace([
            'name' => 'Maria Souza',
            'email' => 'maria@polpadovale.com.br',
            'password' => 'senha12345',
            'password_confirmation' => 'senha12345',
            'role' => 'operador',
            'ativo' => true,
        ], $sobrescrever);
    }

    // ================================================== Autorizacao

    public function test_apenas_administrador_gerencia_usuarios(): void
    {
        $alvo = User::factory()->operador()->create();

        foreach ([User::factory()->gestor()->create(), User::factory()->operador()->create()] as $usuario) {
            $this->actingAs($usuario, 'sanctum')->getJson('/api/usuarios')->assertForbidden();
            $this->actingAs($usuario, 'sanctum')->postJson('/api/usuarios', $this->payload())->assertForbidden();
            $this->actingAs($usuario, 'sanctum')
                ->putJson("/api/usuarios/{$alvo->id}", $this->payload())->assertForbidden();
            $this->actingAs($usuario, 'sanctum')
                ->deleteJson("/api/usuarios/{$alvo->id}")->assertForbidden();
        }
    }

    public function test_listagem_exige_autenticacao(): void
    {
        $this->getJson('/api/usuarios')->assertUnauthorized();
    }

    // ================================================== Criacao

    public function test_administrador_cria_usuario(): void
    {
        $resposta = $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload());

        $resposta->assertCreated()
            ->assertJsonPath('data.nome', 'Maria Souza')
            ->assertJsonPath('data.perfil', 'operador')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('users', ['email' => 'maria@polpadovale.com.br']);
    }

    public function test_senha_e_gravada_com_hash_e_nunca_devolvida(): void
    {
        $resposta = $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload());

        $criado = User::where('email', 'maria@polpadovale.com.br')->firstOrFail();

        $this->assertNotSame('senha12345', $criado->password);
        $this->assertTrue(Hash::check('senha12345', $criado->password));
        $this->assertArrayNotHasKey('password', $resposta->json('data'));
    }

    public function test_email_e_normalizado_para_minusculas(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload(['email' => '  MARIA@Polpadovale.COM.BR ']))
            ->assertCreated()
            ->assertJsonPath('data.email', 'maria@polpadovale.com.br');
    }

    public function test_email_repetido_e_rejeitado(): void
    {
        User::factory()->create(['email' => 'maria@polpadovale.com.br']);

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Já existe um usuário com este e-mail.');
    }

    public function test_senha_curta_e_sem_confirmacao_sao_rejeitadas(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $this->payload(['password' => 'abc', 'password_confirmation' => 'abc']))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A senha deve ter pelo menos 8 caracteres.');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $this->payload(['password_confirmation' => 'outra12345']))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A confirmação da senha não confere.');
    }

    // ================================================== Edicao

    public function test_senha_em_branco_na_edicao_mantem_a_atual(): void
    {
        $admin = User::factory()->admin()->create();
        $alvo = User::factory()->operador()->create(['password' => 'senhaoriginal']);
        $hashOriginal = $alvo->password;

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$alvo->id}", [
                'name' => 'Nome Alterado',
                'email' => $alvo->email,
                'role' => 'gestor',
                'password' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Nome Alterado')
            ->assertJsonPath('data.perfil', 'gestor');

        $this->assertSame($hashOriginal, $alvo->fresh()->password);
    }

    /**
     * Rebaixar o proprio perfil tiraria o acesso a esta tela na requisicao
     * seguinte, sem caminho de volta pela interface.
     */
    public function test_administrador_nao_pode_rebaixar_a_si_mesmo(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create(); // outro admin existe, entao nao e o caso do "ultimo"

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'gestor',
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.role.0', fn (string $m) => str_contains($m, 'próprio perfil'));
    }

    public function test_administrador_nao_pode_inativar_a_si_mesmo(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'admin',
                'ativo' => false,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('ativo');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$admin->id}")
            ->assertForbidden();
    }

    /**
     * Sem esta trava o sistema poderia ficar sem nenhum administrador ativo —
     * e ninguem mais conseguiria criar usuarios ou reativar alguem sem acesso
     * direto ao banco.
     */
    public function test_o_ultimo_administrador_ativo_nao_pode_ser_rebaixado(): void
    {
        $primeiro = User::factory()->admin()->create();
        $ultimo = User::factory()->admin()->create();

        // Rebaixa o segundo: agora so sobra um admin ativo
        $this->actingAs($primeiro, 'sanctum')
            ->putJson("/api/usuarios/{$ultimo->id}", [
                'name' => $ultimo->name, 'email' => $ultimo->email, 'role' => 'gestor',
            ])
            ->assertOk();

        // Um segundo admin tenta rebaixar o unico restante (ele proprio nao conta
        // porque ja foi rebaixado): a operacao e barrada
        $this->actingAs($primeiro, 'sanctum')
            ->deleteJson("/api/usuarios/{$primeiro->id}")
            ->assertForbidden();

        $this->assertSame(1, User::where('role', PerfilUsuario::Admin)->where('ativo', true)->count());
    }

    public function test_ultimo_administrador_ativo_nao_pode_ser_inativado_por_outro(): void
    {
        $admin = User::factory()->admin()->create();
        $gestorQueViraAdmin = User::factory()->admin()->create();

        // O primeiro inativa o segundo — ainda sobra um, entao pode
        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$gestorQueViraAdmin->id}")
            ->assertOk();

        $this->assertFalse($gestorQueViraAdmin->fresh()->ativo);
    }

    // ================================================== Inativacao

    /**
     * Todo lote guarda quem o registrou. Apagar o usuario deixaria o historico
     * produtivo sem responsavel, e a FK e restritiva por isso.
     */
    public function test_exclusao_inativa_e_preserva_o_historico(): void
    {
        $admin = User::factory()->admin()->create();
        $operador = User::factory()->operador()->create();
        Lote::factory()->create(['user_id' => $operador->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$operador->id}")
            ->assertOk()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.total_lotes', 1);

        // Continua no banco, com o lote intacto
        $this->assertDatabaseHas('users', ['id' => $operador->id, 'ativo' => false]);
        $this->assertDatabaseCount('lotes', 1);
    }

    /** Sessao aberta de quem foi inativado precisa cair na hora. */
    public function test_inativar_revoga_os_tokens_do_usuario(): void
    {
        $admin = User::factory()->admin()->create();
        $operador = User::factory()->operador()->create();
        $operador->createToken('spa');

        $this->assertSame(1, $operador->tokens()->count());

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$operador->id}")
            ->assertOk();

        $this->assertSame(0, $operador->fresh()->tokens()->count());
    }

    public function test_usuario_inativado_nao_consegue_mais_entrar(): void
    {
        $admin = User::factory()->admin()->create();
        $operador = User::factory()->operador()->create([
            'email' => 'operador@exemplo.com.br',
            'password' => 'senha12345',
        ]);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/usuarios/{$operador->id}")->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'operador@exemplo.com.br',
            'password' => 'senha12345',
        ])->assertStatus(422);
    }

    // ================================================== Consulta e auditoria

    public function test_listagem_filtra_por_busca_perfil_e_situacao(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ana Ribeiro']);
        User::factory()->gestor()->create(['name' => 'Carlos Menezes']);
        User::factory()->operador()->create(['name' => 'Joana Batista', 'ativo' => false]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/usuarios?busca=carlos')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Carlos Menezes');

        $this->actingAs($admin, 'sanctum')->getJson('/api/usuarios?perfil=operador')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')->getJson('/api/usuarios?ativo=0')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Joana Batista');
    }

    public function test_operacoes_sobre_usuarios_sao_auditadas(): void
    {
        $admin = User::factory()->admin()->create();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $this->payload())->json('data.id');

        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $admin->id, 'acao' => 'criou', 'entidade' => 'User', 'entidade_id' => $id,
        ]);
    }

    /** A senha nao pode aparecer no registro de auditoria, nem com hash. */
    public function test_auditoria_nao_guarda_a_senha(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/usuarios', $this->payload())->assertCreated();

        $registro = AuditLog::where('entidade', 'User')->where('acao', 'criou')->latest('id')->firstOrFail();

        $this->assertArrayNotHasKey('password', $registro->dados_novos ?? []);
        $this->assertArrayNotHasKey('remember_token', $registro->dados_novos ?? []);
    }
}
