<?php

namespace Tests\Feature;

use App\Enums\Role;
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
            'role' => 'funcionario',
            'ativo' => true,
        ], $sobrescrever);
    }

    public function test_apenas_administrador_gerencia_usuarios(): void
    {
        $alvo = User::factory()->funcionario()->create();

        foreach ([User::factory()->gerente()->create(), User::factory()->funcionario()->create()] as $usuario) {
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

    public function test_administrador_cria_usuario(): void
    {
        $resposta = $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload());

        $resposta->assertCreated()
            ->assertJsonPath('data.nome', 'Maria Souza')
            ->assertJsonPath('data.nivel', 'funcionario')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('users', ['email' => 'maria@polpadovale.com.br']);
    }

    public function test_senha_e_gravada_com_hash_e_nunca_devolvida(): void
    {
        $resposta = $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload());

        $criado = User::where('email', 'maria@polpadovale.com.br')->firstOrFail();

        $this->assertNotSame('senha12345', $criado->password);
        $this->assertTrue(Hash::check('senha12345', $criado->password));
        $this->assertArrayNotHasKey('password', $resposta->json('data'));
    }

    public function test_email_e_normalizado_para_minusculas(): void
    {
        $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload(['email' => '  MARIA@Polpadovale.COM.BR ']))
            ->assertCreated()
            ->assertJsonPath('data.email', 'maria@polpadovale.com.br');
    }

    public function test_email_repetido_e_rejeitado(): void
    {
        User::factory()->create(['email' => 'maria@polpadovale.com.br']);

        $this->actingAs(User::factory()->administrador()->create(), 'sanctum')
            ->postJson('/api/usuarios', $this->payload())
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'Já existe um usuário com este e-mail.');
    }

    public function test_senha_curta_e_sem_confirmacao_sao_rejeitadas(): void
    {
        $admin = User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $this->payload(['password' => 'abc', 'password_confirmation' => 'abc']))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A senha deve ter pelo menos 8 caracteres.');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $this->payload(['password_confirmation' => 'outra12345']))
            ->assertStatus(422)
            ->assertJsonPath('errors.password.0', 'A confirmação da senha não confere.');
    }

    public function test_senha_em_branco_na_edicao_mantem_a_atual(): void
    {
        $admin = User::factory()->administrador()->create();
        $alvo = User::factory()->funcionario()->create(['password' => 'senhaoriginal']);
        $hashOriginal = $alvo->password;

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$alvo->id}", [
                'name' => 'Nome Alterado',
                'email' => $alvo->email,
                'role' => 'gerente',
                'password' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Nome Alterado')
            ->assertJsonPath('data.nivel', 'gerente');

        $this->assertSame($hashOriginal, $alvo->fresh()->password);
    }

    public function test_administrador_nao_pode_rebaixar_a_si_mesmo(): void
    {
        $admin = User::factory()->administrador()->create();
        User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'gerente',
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.role.0', fn (string $m) => str_contains($m, 'próprio nível'));
    }

    public function test_administrador_nao_pode_inativar_a_si_mesmo(): void
    {
        $admin = User::factory()->administrador()->create();
        User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/usuarios/{$admin->id}", [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'administrador',
                'ativo' => false,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('ativo');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$admin->id}")
            ->assertForbidden();
    }

    public function test_o_ultimo_administrador_ativo_nao_pode_ser_rebaixado(): void
    {
        $primeiro = User::factory()->administrador()->create();
        $ultimo = User::factory()->administrador()->create();

        $this->actingAs($primeiro, 'sanctum')
            ->putJson("/api/usuarios/{$ultimo->id}", [
                'name' => $ultimo->name, 'email' => $ultimo->email, 'role' => 'gerente',
            ])
            ->assertOk();

        $this->actingAs($primeiro, 'sanctum')
            ->deleteJson("/api/usuarios/{$primeiro->id}")
            ->assertForbidden();

        $this->assertSame(1, User::where('role', Role::Administrador)->where('ativo', true)->count());
    }

    public function test_ultimo_administrador_ativo_nao_pode_ser_inativado_por_outro(): void
    {
        $admin = User::factory()->administrador()->create();
        $gestorQueViraAdmin = User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$gestorQueViraAdmin->id}")
            ->assertOk();

        $this->assertFalse($gestorQueViraAdmin->fresh()->ativo);
    }

    public function test_exclusao_inativa_e_preserva_o_historico(): void
    {
        $admin = User::factory()->administrador()->create();
        $operador = User::factory()->funcionario()->create();
        Lote::factory()->create(['user_id' => $operador->id]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$operador->id}")
            ->assertOk()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.total_lotes', 1);

        $this->assertDatabaseHas('users', ['id' => $operador->id, 'ativo' => false]);
        $this->assertDatabaseCount('lotes', 1);
    }

    public function test_inativar_revoga_os_tokens_do_usuario(): void
    {
        $admin = User::factory()->administrador()->create();
        $operador = User::factory()->funcionario()->create();
        $operador->createToken('spa');

        $this->assertSame(1, $operador->tokens()->count());

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/usuarios/{$operador->id}")
            ->assertOk();

        $this->assertSame(0, $operador->fresh()->tokens()->count());
    }

    public function test_usuario_inativado_nao_consegue_mais_entrar(): void
    {
        $admin = User::factory()->administrador()->create();
        $operador = User::factory()->funcionario()->create([
            'email' => 'operador@exemplo.com.br',
            'password' => 'senha12345',
        ]);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/usuarios/{$operador->id}")->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'operador@exemplo.com.br',
            'password' => 'senha12345',
        ])->assertStatus(422);
    }

    public function test_listagem_filtra_por_busca_perfil_e_situacao(): void
    {
        $admin = User::factory()->administrador()->create(['name' => 'Ana Ribeiro']);
        User::factory()->gerente()->create(['name' => 'Carlos Menezes']);
        User::factory()->funcionario()->create(['name' => 'Joana Batista', 'ativo' => false]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/usuarios?busca=carlos')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Carlos Menezes');

        $this->actingAs($admin, 'sanctum')->getJson('/api/usuarios?nivel=funcionario')
            ->assertOk()->assertJsonCount(1, 'data');

        $this->actingAs($admin, 'sanctum')->getJson('/api/usuarios?ativo=0')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Joana Batista');
    }

    public function test_operacoes_sobre_usuarios_sao_auditadas(): void
    {
        $admin = User::factory()->administrador()->create();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/usuarios', $this->payload())->json('data.id');

        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $admin->id, 'acao' => 'criou', 'entidade' => 'User', 'entidade_id' => $id,
        ]);
    }

    public function test_auditoria_nao_guarda_a_senha(): void
    {
        $admin = User::factory()->administrador()->create();

        $this->actingAs($admin, 'sanctum')->postJson('/api/usuarios', $this->payload())->assertCreated();

        $registro = AuditLog::where('entidade', 'User')->where('acao', 'criou')->latest('id')->firstOrFail();

        $this->assertArrayNotHasKey('password', $registro->dados_novos ?? []);
        $this->assertArrayNotHasKey('remember_token', $registro->dados_novos ?? []);
    }
}
