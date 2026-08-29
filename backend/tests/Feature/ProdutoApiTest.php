<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Lote;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdutoApiTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): User
    {
        return User::factory()->gestor()->create();
    }

    private function operador(): User
    {
        return User::factory()->operador()->create();
    }

    // ------------------------------------------------------------- Leitura

    public function test_listagem_exige_autenticacao(): void
    {
        $this->getJson('/api/produtos')->assertUnauthorized();
    }

    public function test_operador_pode_consultar_produtos(): void
    {
        Produto::factory()->count(3)->create();

        $this->actingAs($this->operador(), 'sanctum')
            ->getJson('/api/produtos')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [['id', 'nome', 'unidade_medida', 'ativo', 'total_lotes']], 'meta']);
    }

    public function test_filtra_por_situacao_e_por_busca(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Manga']);
        Produto::factory()->create(['nome' => 'Polpa de Acerola']);
        Produto::factory()->inativo()->create(['nome' => 'Polpa de Cupuacu']);

        $ativos = $this->actingAs($this->gestor(), 'sanctum')->getJson('/api/produtos?ativo=1');
        $ativos->assertOk()->assertJsonCount(2, 'data');

        $busca = $this->actingAs($this->gestor(), 'sanctum')->getJson('/api/produtos?busca=manga');
        $busca->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'Polpa de Manga');
    }

    public function test_busca_ignora_maiusculas_e_minusculas(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Manga']);

        $this->actingAs($this->gestor(), 'sanctum')
            ->getJson('/api/produtos?busca=MANGA')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // --------------------------------------------------------- Autorizacao

    public function test_operador_nao_pode_criar_produto(): void
    {
        $this->actingAs($this->operador(), 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Caja', 'unidade_medida' => 'kg'])
            ->assertForbidden();

        $this->assertDatabaseCount('produtos', 0);
    }

    /**
     * O authorize() do FormRequest roda antes da validacao. Sem isso, quem nao
     * tem permissao receberia 422 com a lista de campos esperados — vazando o
     * formato do formulario e confundindo a interface.
     */
    public function test_falta_de_permissao_vence_erro_de_validacao(): void
    {
        $this->actingAs($this->operador(), 'sanctum')
            ->postJson('/api/produtos', []) // payload invalido de proposito
            ->assertForbidden();
    }

    public function test_operador_nao_pode_editar_nem_excluir(): void
    {
        $produto = Produto::factory()->create();

        $this->actingAs($this->operador(), 'sanctum')
            ->putJson("/api/produtos/{$produto->id}", ['nome' => 'Outro', 'unidade_medida' => 'kg'])
            ->assertForbidden();

        $this->actingAs($this->operador(), 'sanctum')
            ->deleteJson("/api/produtos/{$produto->id}")
            ->assertForbidden();
    }

    // -------------------------------------------------------------- Escrita

    public function test_gestor_cria_produto_ativo_por_padrao(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')->postJson('/api/produtos', [
            'nome' => 'Polpa de Caja',
            'unidade_medida' => 'kg',
            'descricao' => 'Polpa integral congelada.',
        ]);

        $resposta->assertCreated()
            ->assertJsonPath('data.nome', 'Polpa de Caja')
            // Sem default explicito no model, a instancia recem-criada
            // devolveria null aqui, mesmo com o banco gravando true.
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.total_lotes', 0);

        $this->assertDatabaseHas('produtos', ['nome' => 'Polpa de Caja', 'ativo' => true]);
    }

    public function test_nome_repetido_e_rejeitado(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Manga']);

        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg'])
            ->assertStatus(422)
            ->assertJsonPath('errors.nome.0', 'Já existe um produto com este nome.');
    }

    public function test_espacos_em_volta_do_nome_sao_removidos(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/produtos', ['nome' => '   Polpa de Caja   ', 'unidade_medida' => 'kg'])
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Polpa de Caja');
    }

    public function test_unidade_de_medida_fora_da_lista_e_rejeitada(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Caja', 'unidade_medida' => 'arroba'])
            ->assertStatus(422)
            ->assertJsonPath('errors.unidade_medida.0', 'Escolha uma unidade de medida da lista.');
    }

    public function test_gestor_edita_produto_sem_colidir_com_o_proprio_nome(): void
    {
        $produto = Produto::factory()->create(['nome' => 'Polpa de Manga']);

        $this->actingAs($this->gestor(), 'sanctum')
            ->putJson("/api/produtos/{$produto->id}", [
                'nome' => 'Polpa de Manga',
                'unidade_medida' => 'kg',
                'ativo' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.ativo', false);
    }

    // -------------------------------------------------------------- Exclusao

    public function test_produto_sem_lotes_pode_ser_excluido(): void
    {
        $produto = Produto::factory()->create();

        $this->actingAs($this->gestor(), 'sanctum')
            ->deleteJson("/api/produtos/{$produto->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('produtos', ['id' => $produto->id]);
    }

    /**
     * A rastreabilidade historica depende do produto: apaga-lo deixaria lotes
     * orfaos. A saida correta e inativar.
     */
    public function test_produto_com_lotes_nao_pode_ser_excluido(): void
    {
        $produto = Produto::factory()->create();
        Lote::factory()->create(['produto_id' => $produto->id]);

        $this->actingAs($this->gestor(), 'sanctum')
            ->deleteJson("/api/produtos/{$produto->id}")
            ->assertStatus(422)
            ->assertJsonPath('errors.produto.0', fn (string $mensagem) => str_contains($mensagem, 'não pode ser excluído'));

        $this->assertDatabaseHas('produtos', ['id' => $produto->id]);
    }

    public function test_produto_em_uso_pode_ser_inativado(): void
    {
        $produto = Produto::factory()->create();
        Lote::factory()->create(['produto_id' => $produto->id]);

        $this->actingAs($this->gestor(), 'sanctum')
            ->putJson("/api/produtos/{$produto->id}", [
                'nome' => $produto->nome,
                'unidade_medida' => $produto->unidade_medida,
                'ativo' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.ativo', false)
            ->assertJsonPath('data.total_lotes', 1);
    }

    // -------------------------------------------------------------- Auditoria

    public function test_criacao_e_edicao_sao_auditadas(): void
    {
        $gestor = $this->gestor();

        $criado = $this->actingAs($gestor, 'sanctum')->postJson('/api/produtos', [
            'nome' => 'Polpa de Caja',
            'unidade_medida' => 'kg',
        ])->json('data.id');

        $this->actingAs($gestor, 'sanctum')->putJson("/api/produtos/{$criado}", [
            'nome' => 'Polpa de Caja Doce',
            'unidade_medida' => 'kg',
        ])->assertOk();

        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $gestor->id, 'acao' => 'criou', 'entidade' => 'Produto', 'entidade_id' => $criado,
        ]);
        $this->assertDatabaseHas((new AuditLog)->getTable(), [
            'user_id' => $gestor->id, 'acao' => 'atualizou', 'entidade' => 'Produto', 'entidade_id' => $criado,
        ]);
    }
}
