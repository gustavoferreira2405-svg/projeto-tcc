<?php

namespace Tests\Feature;

use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MateriaPrimaApiTest extends TestCase
{
    use RefreshDatabase;

    private function gestor(): User
    {
        return User::factory()->gestor()->create();
    }

    public function test_operador_consulta_mas_nao_altera(): void
    {
        $operador = User::factory()->operador()->create();
        MateriaPrima::factory()->count(2)->create();

        $this->actingAs($operador, 'sanctum')->getJson('/api/materias-primas')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($operador, 'sanctum')
            ->postJson('/api/materias-primas', ['nome' => 'Manga', 'unidade_medida' => 'kg'])
            ->assertForbidden();
    }

    public function test_gestor_cria_com_custo_de_referencia(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', [
                'nome' => 'Manga Tommy in natura',
                'unidade_medida' => 'kg',
                'custo_unitario_referencia' => 2.85,
            ])
            ->assertCreated()
            ->assertJsonPath('data.nome', 'Manga Tommy in natura')
            ->assertJsonPath('data.ativo', true);

        $this->assertDatabaseHas('materias_primas', ['nome' => 'Manga Tommy in natura']);
    }

    /**
     * O estoque minimo alimenta o alerta de reposicao. Ate a etapa 9 o campo
     * existia no banco e era usado pelo EstoqueService, mas nao passava pelo
     * FormRequest nem aparecia no Resource: so dava para definir direto no
     * banco. Este teste fecha o caminho de ponta a ponta.
     */
    public function test_estoque_minimo_e_gravado_e_devolvido(): void
    {
        $resposta = $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', [
                'nome' => 'Acido citrico',
                'unidade_medida' => 'kg',
                'estoque_minimo' => 8,
            ])
            ->assertCreated()
            ->assertJsonPath('data.estoque_minimo', '8.0000');

        $this->assertDatabaseHas('materias_primas', [
            'id' => $resposta->json('data.id'),
            'estoque_minimo' => 8,
        ]);
    }

    /**
     * Sem minimo a materia-prima nao entra no alerta. E o caso da fruta in
     * natura, comprada por demanda: um minimo ali avisaria o tempo todo.
     */
    public function test_estoque_minimo_e_opcional(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', [
                'nome' => 'Manga Tommy in natura',
                'unidade_medida' => 'kg',
            ])
            ->assertCreated()
            ->assertJsonPath('data.estoque_minimo', null);
    }

    public function test_estoque_minimo_negativo_e_rejeitado(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', [
                'nome' => 'Acido citrico',
                'unidade_medida' => 'kg',
                'estoque_minimo' => -5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('estoque_minimo');
    }

    public function test_custo_de_referencia_e_opcional(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', ['nome' => 'Agua tratada', 'unidade_medida' => 'L'])
            ->assertCreated()
            ->assertJsonPath('data.custo_unitario_referencia', null);
    }

    public function test_custo_de_referencia_negativo_e_rejeitado(): void
    {
        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', [
                'nome' => 'Manga',
                'unidade_medida' => 'kg',
                'custo_unitario_referencia' => -1,
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.custo_unitario_referencia.0', 'O custo de referência não pode ser negativo.');
    }

    public function test_nome_repetido_e_rejeitado(): void
    {
        MateriaPrima::factory()->create(['nome' => 'Manga Tommy in natura']);

        $this->actingAs($this->gestor(), 'sanctum')
            ->postJson('/api/materias-primas', ['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg'])
            ->assertStatus(422)
            ->assertJsonPath('errors.nome.0', 'Já existe uma matéria-prima com este nome.');
    }

    public function test_materia_prima_sem_consumo_pode_ser_excluida(): void
    {
        $materiaPrima = MateriaPrima::factory()->create();

        $this->actingAs($this->gestor(), 'sanctum')
            ->deleteJson("/api/materias-primas/{$materiaPrima->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('materias_primas', ['id' => $materiaPrima->id]);
    }

    /**
     * A materia-prima consumida e o que sustenta a rastreabilidade a jusante:
     * apaga-la romperia o vinculo entre o lote de origem e os lotes produzidos.
     */
    public function test_materia_prima_ja_consumida_nao_pode_ser_excluida(): void
    {
        $materiaPrima = MateriaPrima::factory()->create();
        LoteMateriaPrima::factory()->create(['materia_prima_id' => $materiaPrima->id]);

        $this->actingAs($this->gestor(), 'sanctum')
            ->deleteJson("/api/materias-primas/{$materiaPrima->id}")
            ->assertStatus(422)
            ->assertJsonPath(
                'errors.materia_prima.0',
                fn (string $mensagem) => str_contains($mensagem, 'não pode ser excluída'),
            );

        $this->assertDatabaseHas('materias_primas', ['id' => $materiaPrima->id]);
    }

    public function test_contagem_de_consumos_e_devolvida(): void
    {
        $materiaPrima = MateriaPrima::factory()->create();
        LoteMateriaPrima::factory()->count(3)->create(['materia_prima_id' => $materiaPrima->id]);

        $this->actingAs($this->gestor(), 'sanctum')
            ->getJson("/api/materias-primas/{$materiaPrima->id}")
            ->assertOk()
            ->assertJsonPath('data.total_consumos', 3);
    }
}
