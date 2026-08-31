<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditoriaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_apenas_administrador_consulta_a_auditoria(): void
    {
        $this->getJson('/api/auditoria')->assertUnauthorized();

        $this->actingAs(User::factory()->gestor()->create(), 'sanctum')
            ->getJson('/api/auditoria')->assertForbidden();

        $this->actingAs(User::factory()->operador()->create(), 'sanctum')
            ->getJson('/api/auditoria')->assertForbidden();

        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->getJson('/api/auditoria')->assertOk();
    }

    public function test_lista_o_que_foi_registrado_com_o_autor(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Ana Ribeiro']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Caja', 'unidade_medida' => 'kg'])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/auditoria')
            ->assertOk()
            ->assertJsonPath('data.0.acao', 'criou')
            ->assertJsonPath('data.0.entidade', 'Produto')
            ->assertJsonPath('data.0.usuario.nome', 'Ana Ribeiro')
            ->assertJsonStructure(['data' => [['id', 'acao', 'entidade', 'ip', 'registrado_em', 'alteracoes']]]);
    }

    /**
     * Mostrar todas as colunas de um lote editado esconderia o que de fato
     * mudou no meio de dezenas de campos iguais.
     */
    public function test_traz_apenas_os_campos_que_mudaram(): void
    {
        $admin = User::factory()->admin()->create();
        $produto = Produto::factory()->create(['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/produtos/{$produto->id}", [
                'nome' => 'Polpa de Manga Tommy',
                'unidade_medida' => 'kg',
            ])
            ->assertOk();

        $alteracoes = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/auditoria?acao=atualizou')
            ->assertOk()
            ->json('data.0.alteracoes');

        $campos = array_column($alteracoes, 'campo');

        $this->assertContains('nome', $campos);
        $this->assertNotContains('unidade_medida', $campos);
        $this->assertNotContains('updated_at', $campos);

        $mudancaDoNome = collect($alteracoes)->firstWhere('campo', 'nome');
        $this->assertSame('Polpa de Manga', $mudancaDoNome['de']);
        $this->assertSame('Polpa de Manga Tommy', $mudancaDoNome['para']);
    }

    public function test_filtra_por_acao_entidade_e_autor(): void
    {
        $admin = User::factory()->admin()->create();
        $outro = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Caja', 'unidade_medida' => 'kg']);
        $this->actingAs($outro, 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Fazenda Nova']);

        $this->actingAs($admin, 'sanctum')->getJson('/api/auditoria?entidade=Produto')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.entidade', 'Produto');

        $this->actingAs($admin, 'sanctum')->getJson("/api/auditoria?user_id={$outro->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.entidade', 'Fornecedor');

        $this->actingAs($admin, 'sanctum')->getJson('/api/auditoria?acao=criou')
            ->assertOk()->assertJsonCount(2, 'data');
    }

    /** As opcoes de filtro saem do proprio banco, sem constante para manter. */
    public function test_devolve_as_acoes_e_entidades_realmente_registradas(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Caja', 'unidade_medida' => 'kg']);

        $resposta = $this->actingAs($admin, 'sanctum')->getJson('/api/auditoria');

        $resposta->assertOk();
        $this->assertContains('criou', $resposta->json('opcoes.acoes'));
        $this->assertContains('Produto', $resposta->json('opcoes.entidades'));
    }

    /**
     * A tabela e append-only: sem isso o registro deixaria de servir como
     * prova do que aconteceu.
     */
    public function test_auditoria_nao_aceita_escrita_nem_exclusao(): void
    {
        $admin = User::factory()->admin()->create();
        AuditLog::create([
            'user_id' => $admin->id, 'acao' => 'criou', 'entidade' => 'Produto',
            'entidade_id' => 1, 'ip' => '127.0.0.1', 'created_at' => now(),
        ]);

        // Só GET existe: qualquer outro verbo no mesmo caminho é recusado,
        // e não há rota alguma para um registro individual.
        $this->actingAs($admin, 'sanctum')->postJson('/api/auditoria', [])->assertStatus(405);
        $this->actingAs($admin, 'sanctum')->putJson('/api/auditoria', [])->assertStatus(405);
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/auditoria')->assertStatus(405);
        $this->actingAs($admin, 'sanctum')->deleteJson('/api/auditoria/1')->assertNotFound();
    }

    public function test_periodo_invertido_e_rejeitado(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum')
            ->getJson('/api/auditoria?data_inicio=2026-07-01&data_fim=2026-06-01')
            ->assertStatus(422)
            ->assertJsonValidationErrors('data_fim');
    }
}
