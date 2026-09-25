<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RedefinicaoDeSenha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SenhaTest extends TestCase
{
    use RefreshDatabase;

    public function test_esqueci_a_senha_envia_link_que_aponta_para_o_front(): void
    {
        Notification::fake();
        $usuario = User::factory()->create(['email' => 'ana@exemplo.com']);

        $this->postJson('/api/auth/esqueci-senha', ['email' => 'ANA@exemplo.com'])
            ->assertOk()
            ->assertJsonPath('mensagem', fn (string $m) => str_contains($m, 'Se houver uma conta'));

        Notification::assertSentTo($usuario, RedefinicaoDeSenha::class, function (RedefinicaoDeSenha $aviso) use ($usuario) {
            return str_starts_with($aviso->url($usuario), 'http://localhost:5173/redefinir-senha?token=');
        });
    }

    public function test_esqueci_a_senha_nao_revela_se_o_email_existe(): void
    {
        Notification::fake();
        User::factory()->create(['email' => 'ana@exemplo.com']);

        $existente = $this->postJson('/api/auth/esqueci-senha', ['email' => 'ana@exemplo.com'])->json('mensagem');
        $inexistente = $this->postJson('/api/auth/esqueci-senha', ['email' => 'ninguem@exemplo.com'])
            ->assertOk()
            ->json('mensagem');

        $this->assertSame($existente, $inexistente);
    }

    public function test_usuario_inativo_nao_recebe_link(): void
    {
        Notification::fake();
        User::factory()->inativo()->create(['email' => 'saiu@exemplo.com']);

        $this->postJson('/api/auth/esqueci-senha', ['email' => 'saiu@exemplo.com'])->assertOk();

        Notification::assertNothingSent();
    }

    public function test_redefinir_troca_a_senha_e_encerra_as_sessoes(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@exemplo.com']);
        $usuario->createToken('spa');
        $token = Password::createToken($usuario);

        $this->postJson('/api/auth/redefinir-senha', [
            'token' => $token,
            'email' => 'ana@exemplo.com',
            'password' => 'novaSenha99',
            'password_confirmation' => 'novaSenha99',
        ])->assertOk();

        $this->assertTrue(Hash::check('novaSenha99', $usuario->fresh()->password));
        $this->assertSame(0, $usuario->tokens()->count());

        $this->postJson('/api/auth/login', ['email' => 'ana@exemplo.com', 'password' => 'novaSenha99'])
            ->assertOk();
    }

    public function test_link_invalido_e_recusado_em_portugues(): void
    {
        User::factory()->create(['email' => 'ana@exemplo.com']);

        $resposta = $this->postJson('/api/auth/redefinir-senha', [
            'token' => 'token-inventado',
            'email' => 'ana@exemplo.com',
            'password' => 'novaSenha99',
            'password_confirmation' => 'novaSenha99',
        ])->assertStatus(422)->assertJsonValidationErrors('token');

        $this->assertStringContainsString('inválido ou já expirou', $resposta->json('errors.token.0'));
    }

    public function test_link_so_serve_uma_vez(): void
    {
        $usuario = User::factory()->create(['email' => 'ana@exemplo.com']);
        $token = Password::createToken($usuario);
        $dados = [
            'token' => $token,
            'email' => 'ana@exemplo.com',
            'password' => 'novaSenha99',
            'password_confirmation' => 'novaSenha99',
        ];

        $this->postJson('/api/auth/redefinir-senha', $dados)->assertOk();
        $this->postJson('/api/auth/redefinir-senha', $dados)->assertStatus(422);
    }

    public function test_alterar_senha_exige_a_senha_atual(): void
    {
        $usuario = User::factory()->create(['password' => 'senhaAntiga1']);

        $this->actingAs($usuario, 'sanctum')
            ->putJson('/api/auth/senha', [
                'senha_atual' => 'errada123',
                'password' => 'senhaNova22',
                'password_confirmation' => 'senhaNova22',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('senha_atual');

        $this->assertTrue(Hash::check('senhaAntiga1', $usuario->fresh()->password));
    }

    public function test_alterar_senha_mantem_a_sessao_atual_e_encerra_as_outras(): void
    {
        $usuario = User::factory()->create(['password' => 'senhaAntiga1']);
        $atual = $usuario->createToken('spa');
        $usuario->createToken('spa');
        $usuario->createToken('spa');

        $this->withToken($atual->plainTextToken)
            ->putJson('/api/auth/senha', [
                'senha_atual' => 'senhaAntiga1',
                'password' => 'senhaNova22',
                'password_confirmation' => 'senhaNova22',
            ])
            ->assertOk();

        $this->assertSame([$atual->accessToken->id], $usuario->tokens()->pluck('id')->all());
        $this->assertTrue(Hash::check('senhaNova22', $usuario->fresh()->password));
    }

    public function test_nova_senha_igual_a_atual_e_recusada(): void
    {
        $usuario = User::factory()->create(['password' => 'senhaAntiga1']);

        $this->actingAs($usuario, 'sanctum')
            ->putJson('/api/auth/senha', [
                'senha_atual' => 'senhaAntiga1',
                'password' => 'senhaAntiga1',
                'password_confirmation' => 'senhaAntiga1',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    public function test_atualizar_perfil_nao_aceita_email_de_outra_pessoa(): void
    {
        User::factory()->create(['email' => 'ocupado@exemplo.com']);
        $usuario = User::factory()->create(['email' => 'eu@exemplo.com']);

        $this->actingAs($usuario, 'sanctum')
            ->putJson('/api/auth/perfil', ['nome' => 'Eu Mesmo', 'email' => 'OCUPADO@exemplo.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->actingAs($usuario, 'sanctum')
            ->putJson('/api/auth/perfil', ['nome' => '  Eu Mesmo  ', 'email' => 'Novo@Exemplo.com'])
            ->assertOk()
            ->assertJsonPath('data.nome', 'Eu Mesmo')
            ->assertJsonPath('data.email', 'novo@exemplo.com');
    }

    public function test_email_de_redefinicao_sai_em_portugues(): void
    {
        $usuario = User::factory()->create(['name' => 'Ana']);

        $html = (string) (new RedefinicaoDeSenha('abc123'))->toMail($usuario)->render();

        $this->assertStringContainsString('Olá, Ana!', $html);
        $this->assertStringContainsString('Criar uma nova senha', $html);
        $this->assertStringContainsString('não funcionar', $html);
        $this->assertStringNotContainsString('having trouble', $html);
        $this->assertStringNotContainsString('All rights reserved', $html);
    }
}
