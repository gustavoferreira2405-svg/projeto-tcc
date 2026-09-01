<?php

namespace Tests\Feature;

use App\Models\Fornecedor;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FornecedorApiTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): User
    {
        return User::factory()->gestor()->create();
    }

    public function test_operador_consulta_mas_nao_altera(): void
    {
        $operador = User::factory()->operador()->create();
        Fornecedor::factory()->count(2)->create();

        $this->actingAs($operador, 'sanctum')->getJson('/api/fornecedores')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($operador, 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Sitio Boa Esperanca'])
            ->assertForbidden();
    }

    public function test_gestor_cria_fornecedor(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/fornecedores', [
                'nome' => 'Sitio Boa Esperanca',
                'documento' => '12.345.678/0001-90',
                'contato' => '(86) 99912-3344',
            ])
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Sitio Boa Esperanca');
    }

    public function test_documento_e_contato_sao_opcionais(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Cooperativa do Vale'])
            ->assertCreated()
            ->assertJsonPath('data.documento', null)
            ->assertJsonPath('data.contato', null);
    }

    /**
     * Sem a normalizacao de string vazia para null, o segundo fornecedor sem
     * documento colidiria com o primeiro na regra de unicidade.
     */
    public function test_varios_fornecedores_podem_ficar_sem_documento(): void
    {
        $gestor = $this->gestor();

        $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Fornecedor A', 'documento' => ''])
            ->assertCreated();

        $this->actingAs($gestor, 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Fornecedor B', 'documento' => ''])
            ->assertCreated();

        $this->assertDatabaseCount('fornecedores', 2);
        $this->assertSame(2, Fornecedor::whereNull('documento')->count());
    }

    public function test_documento_repetido_e_rejeitado(): void
    {
        Fornecedor::factory()->create(['documento' => '12.345.678/0001-90']);

        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/fornecedores', [
                'nome' => 'Outro Fornecedor',
                'documento' => '12.345.678/0001-90',
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.documento.0', 'Já existe um fornecedor com este documento.');
    }

    public function test_busca_encontra_por_nome_ou_documento(): void
    {
        Fornecedor::factory()->create(['nome' => 'Sitio Boa Esperanca', 'documento' => '11.111.111/0001-11']);
        Fornecedor::factory()->create(['nome' => 'Fazenda Santa Rita', 'documento' => '22.222.222/0001-22']);

        $porNome = $this->actingAs($this->gestor(), 'sanctum')->getJson('/api/fornecedores?busca=santa');
        $porNome->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Fazenda Santa Rita');

        $porDocumento = $this->actingAs($this->gestor(), 'sanctum')->getJson('/api/fornecedores?busca=11.111');
        $porDocumento->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nome', 'Sitio Boa Esperanca');
    }

    public function test_fornecedor_sem_vinculo_pode_ser_excluido(): void
    {
        $fornecedor = Fornecedor::factory()->create();

        $this->actingAs($this->gestor(), 'sanctum')
            ->deleteJson("/api/fornecedores/{$fornecedor->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('fornecedores', ['id' => $fornecedor->id]);
    }

    /**
     * O fornecedor vinculado a um recebimento e a prova documental da
     * procedencia daquela materia-prima. Excluir apagaria a origem registrada.
     *
     * O vinculo mudou de lugar: antes ficava em cada linha de consumo, agora
     * fica no recebimento — e a entrega que tem fornecedor, nao cada uso da
     * materia-prima na producao.
     */
    public function test_fornecedor_vinculado_a_recebimento_nao_pode_ser_excluido(): void
    {
        $fornecedor = Fornecedor::factory()->create();
        Recebimento::factory()->create(['fornecedor_id' => $fornecedor->id]);

        $this->actingAs($this->gestor(), 'sanctum')
            ->deleteJson("/api/fornecedores/{$fornecedor->id}")
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.fornecedor.0',
                fn (string $mensagem) => str_contains($mensagem, 'não pode ser excluído'),
            );

        $this->assertDatabaseHas('fornecedores', ['id' => $fornecedor->id]);
    }
}
