<?php

namespace Tests\Feature;

use App\Enums\PerfilUsuario;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_valido_recebe_token_e_seus_dados(): void
    {
        $usuario = User::factory()->create([
            'email' => 'gestor@exemplo.com.br',
            'password' => 'senha123',
            'role' => PerfilUsuario::Gestor,
        ]);

        $resposta = $this->postJson('/api/auth/login', [
            'email' => 'gestor@exemplo.com.br',
            'password' => 'senha123',
        ]);

        $resposta->assertOk()
            ->assertJsonPath('usuario.id', $usuario->id)
            ->assertJsonPath('usuario.perfil', 'gestor')
            ->assertJsonPath('usuario.permissoes.gerencia_cadastros', true)
            ->assertJsonPath('usuario.permissoes.gerencia_usuarios', false)
            ->assertJsonStructure(['token']);
    }

    public function test_senha_incorreta_e_rejeitada_sem_revelar_se_o_email_existe(): void
    {
        User::factory()->create([
            'email' => 'gestor@exemplo.com.br',
            'password' => 'senha123',
        ]);

        $existente = $this->postJson('/api/auth/login', [
            'email' => 'gestor@exemplo.com.br',
            'password' => 'errada',
        ]);

        $inexistente = $this->postJson('/api/auth/login', [
            'email' => 'ninguem@exemplo.com.br',
            'password' => 'errada',
        ]);

        $existente->assertStatus(422);
        $inexistente->assertStatus(422);

        // Mensagem identica nos dois casos: nao serve para enumerar usuarios.
        $this->assertSame(
            $existente->json('errors.email'),
            $inexistente->json('errors.email'),
        );
    }

    public function test_usuario_inativo_nao_entra(): void
    {
        User::factory()->create([
            'email' => 'desligado@exemplo.com.br',
            'password' => 'senha123',
            'ativo' => false,
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'desligado@exemplo.com.br',
            'password' => 'senha123',
        ])->assertStatus(422);
    }

    public function test_rotas_protegidas_exigem_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_me_devolve_o_usuario_do_token(): void
    {
        $usuario = User::factory()->create(['role' => PerfilUsuario::Operador]);

        $this->actingAs($usuario, 'sanctum')
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $usuario->id)
            ->assertJsonPath('data.permissoes.gerencia_cadastros', false);
    }

    public function test_login_e_registrado_na_auditoria(): void
    {
        $usuario = User::factory()->create([
            'email' => 'gestor@exemplo.com.br',
            'password' => 'senha123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'gestor@exemplo.com.br',
            'password' => 'senha123',
        ])->assertOk();

        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $usuario->id,
            'acao' => 'login',
            'entidade' => 'User',
        ]);
    }

    public function test_a_senha_nunca_aparece_na_resposta(): void
    {
        $usuario = User::factory()->create(['password' => 'senha123']);

        $resposta = $this->actingAs($usuario, 'sanctum')->getJson('/api/auth/me');

        $this->assertArrayNotHasKey('password', $resposta->json('data'));
    }
}
