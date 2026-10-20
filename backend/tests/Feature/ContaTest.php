<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Empresa;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $empresa
     * @param  array<string, mixed>  $usuario
     * @return array<string, mixed>
     */
    private function payload(array $empresa = [], array $usuario = []): array
    {
        return [
            'empresa' => array_replace([
                'razao_social' => 'Laticínios Serra Azul Ltda',
                'nome_fantasia' => 'Serra Azul',
                'cnpj' => '11.444.777/0001-61',
                'inscricao_estadual' => '123456789',
                'registro_orgao' => 'SIE',
                'registro_numero' => '0457',
                'cep' => '64000-000',
                'logradouro' => 'Rua das Flores',
                'numero' => '120',
                'complemento' => null,
                'bairro' => 'Centro',
                'municipio' => 'Teresina',
                'uf' => 'pi',
                'telefone' => '(86) 99999-1234',
                'email' => 'contato@serraazul.com.br',
                'responsavel_tecnico' => 'Marta Lima',
                'responsavel_registro' => 'CRMV-PI 1234',
            ], $empresa),
            'usuario' => array_replace([
                'nome' => 'Rafael Sousa',
                'email' => 'Rafael@SerraAzul.com.br',
                'password' => 'queijo2026',
                'password_confirmation' => 'queijo2026',
            ], $usuario),
        ];
    }

    public function test_cria_a_empresa_e_o_administrador_juntos(): void
    {
        $resposta = $this->postJson('/api/auth/registrar', $this->payload())
            ->assertCreated()
            ->assertJsonPath('usuario.nivel', 'administrador')
            ->assertJsonPath('usuario.email', 'rafael@serraazul.com.br')
            ->assertJsonPath('usuario.empresa.cnpj_formatado', '11.444.777/0001-61')
            ->assertJsonPath('usuario.empresa.uf', 'PI');

        $this->assertNotEmpty($resposta->json('token'));

        $empresa = Empresa::where('cnpj', '11444777000161')->firstOrFail();
        $this->assertSame('64000000', $empresa->cep);
        $this->assertSame($empresa->id, User::where('email', 'rafael@serraazul.com.br')->value('empresa_id'));
    }

    public function test_o_token_do_cadastro_ja_da_acesso(): void
    {
        $token = $this->postJson('/api/auth/registrar', $this->payload())->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.empresa.nome_exibicao', 'Serra Azul');
    }

    public function test_conta_nova_nasce_vazia_e_nao_ve_dados_das_outras(): void
    {
        Produto::factory()->count(3)->create();

        $token = $this->postJson('/api/auth/registrar', $this->payload())->json('token');

        $this->withToken($token)
            ->getJson('/api/produtos')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_perfil_enviado_pelo_cliente_e_ignorado(): void
    {
        $this->postJson('/api/auth/registrar', $this->payload(usuario: ['role' => 'funcionario']))
            ->assertCreated();

        $this->assertSame(
            Role::Administrador,
            User::where('email', 'rafael@serraazul.com.br')->firstOrFail()->role,
        );
    }

    public function test_cnpj_com_digito_errado_e_recusado(): void
    {
        $resposta = $this->postJson('/api/auth/registrar', $this->payload(['cnpj' => '11.444.777/0001-62']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('empresa.cnpj');

        $this->assertStringContainsString('não é válido', $resposta->json('errors')['empresa.cnpj'][0]);
    }

    public function test_cnpj_ja_cadastrado_e_recusado_mesmo_escrito_de_outro_jeito(): void
    {
        Empresa::factory()->create(['cnpj' => '11444777000161']);

        $this->postJson('/api/auth/registrar', $this->payload(['cnpj' => '11 444 777 0001 61']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('empresa.cnpj');

        $this->assertSame(1, Empresa::count());
    }

    public function test_email_em_uso_e_recusado_sem_diferenciar_maiusculas(): void
    {
        User::factory()->create(['email' => 'rafael@serraazul.com.br']);

        $this->postJson('/api/auth/registrar', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('usuario.email');
    }

    public function test_senha_sem_numero_e_recusada(): void
    {
        $resposta = $this->postJson('/api/auth/registrar', $this->payload(usuario: [
            'password' => 'somenteletras',
            'password_confirmation' => 'somenteletras',
        ]))->assertStatus(422);

        $this->assertStringContainsString('letras e números', $resposta->json('errors')['usuario.password'][0]);
    }

    public function test_endereco_e_obrigatorio(): void
    {
        $this->postJson('/api/auth/registrar', $this->payload(['cep' => '', 'logradouro' => '', 'uf' => 'XX']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['empresa.cep', 'empresa.logradouro', 'empresa.uf']);
    }

    public function test_numero_do_registro_e_exigido_quando_ha_orgao(): void
    {
        $this->postJson('/api/auth/registrar', $this->payload(['registro_orgao' => 'MAPA', 'registro_numero' => '']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('empresa.registro_numero');
    }

    public function test_falha_no_cadastro_nao_deixa_empresa_orfa(): void
    {
        User::factory()->create(['email' => 'rafael@serraazul.com.br']);

        $this->postJson('/api/auth/registrar', $this->payload())->assertStatus(422);

        $this->assertFalse(Empresa::where('cnpj', '11444777000161')->exists());
    }

    public function test_opcoes_de_cadastro_sao_publicas(): void
    {
        $this->getJson('/api/auth/opcoes-de-cadastro')
            ->assertOk()
            ->assertJsonCount(27, 'data.ufs')
            ->assertJsonCount(5, 'data.orgaos_de_registro');
    }
}
