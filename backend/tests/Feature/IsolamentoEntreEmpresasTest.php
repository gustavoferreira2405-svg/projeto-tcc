<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\CodigoLoteService;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class IsolamentoEntreEmpresasTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresaA;

    private Empresa $empresaB;

    private User $gestorA;

    private User $gestorB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresaA = Empresa::factory()->create();
        $this->empresaB = Empresa::factory()->create();
        $this->gestorA = User::factory()->gerente()->for($this->empresaA)->create();
        $this->gestorB = User::factory()->gerente()->for($this->empresaB)->create();
    }

    public function test_listagem_mostra_so_os_registros_da_propria_empresa(): void
    {
        Produto::factory()->for($this->empresaA)->create(['nome' => 'Polpa da A']);
        Produto::factory()->for($this->empresaB)->create(['nome' => 'Polpa da B']);

        $this->actingAs($this->gestorA, 'sanctum')
            ->getJson('/api/produtos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', 'Polpa da A');
    }

    public function test_registro_de_outra_empresa_responde_404_e_nao_403(): void
    {
        $produtoDaB = Produto::factory()->for($this->empresaB)->create();

        $this->actingAs($this->gestorA, 'sanctum')
            ->getJson("/api/produtos/{$produtoDaB->id}")
            ->assertNotFound();

        $this->actingAs($this->gestorA, 'sanctum')
            ->putJson("/api/produtos/{$produtoDaB->id}", ['nome' => 'Invadido', 'unidade_medida' => 'kg'])
            ->assertNotFound();

        $this->assertNotSame('Invadido', $produtoDaB->fresh()->nome);
    }

    public function test_lote_nao_aceita_recebimento_de_outra_empresa(): void
    {
        $produtoDaA = Produto::factory()->for($this->empresaA)->create();
        $recebimentoDaB = Recebimento::factory()->for($this->empresaB)->create(['quantidade_recebida' => 1000]);

        $this->actingAs($this->gestorA, 'sanctum')
            ->postJson('/api/lotes', [
                'produto_id' => $produtoDaA->id,
                'quantidade_produzida' => 10,
                'data_fabricacao' => Limites::hoje()->toDateString(),
                'materias_primas' => [[
                    'recebimento_id' => $recebimentoDaB->id,
                    'principal' => true,
                    'quantidade_utilizada' => 20,
                ]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('materias_primas.0.recebimento_id');
    }

    public function test_recebimento_nao_aceita_materia_prima_de_outra_empresa(): void
    {
        $materiaPrimaDaB = MateriaPrima::factory()->for($this->empresaB)->create();

        $this->actingAs($this->gestorA, 'sanctum')
            ->postJson('/api/recebimentos', [
                'materia_prima_id' => $materiaPrimaDaB->id,
                'numero_lote' => 'LOTE-X',
                'procedencia' => 'Qualquer lugar',
                'custo_unitario' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('materia_prima_id');
    }

    public function test_rastreabilidade_nao_encontra_lote_de_outra_empresa(): void
    {
        Lote::factory()->for($this->empresaB)->create(['codigo_lote' => 'PMA-20260901-001']);

        $this->actingAs($this->gestorA, 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-20260901-001')
            ->assertNotFound();
    }

    public function test_mesmo_nome_pode_existir_em_empresas_diferentes_mas_nao_na_mesma(): void
    {
        Produto::factory()->for($this->empresaB)->create(['nome' => 'Polpa de Manga']);

        $this->actingAs($this->gestorA, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg'])
            ->assertCreated();

        $this->actingAs($this->gestorA, 'sanctum')
            ->postJson('/api/produtos', ['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('nome');
    }

    public function test_codigo_de_lote_e_sequencial_dentro_de_cada_empresa(): void
    {
        $mangaDaA = Produto::factory()->for($this->empresaA)->create(['nome' => 'Polpa de Manga']);
        $mangaDaB = Produto::factory()->for($this->empresaB)->create(['nome' => 'Polpa de Manga']);

        Lote::factory()->for($this->empresaB)->create([
            'produto_id' => $mangaDaB->id,
            'codigo_lote' => 'PMA-20260901-001',
        ]);

        $codigo = app(CodigoLoteService::class)->gerar($mangaDaA, Carbon::parse('2026-09-01'));

        $this->assertSame('PMA-20260901-001', $codigo);

        Lote::factory()->for($this->empresaA)->create([
            'produto_id' => $mangaDaA->id,
            'codigo_lote' => $codigo,
        ]);

        $this->assertSame(2, Lote::withoutGlobalScopes()->where('codigo_lote', 'PMA-20260901-001')->count());
    }

    public function test_registro_novo_nasce_na_empresa_de_quem_registrou(): void
    {
        $this->actingAs($this->gestorA, 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Sitio Novo'])
            ->assertCreated();

        $this->assertSame(
            $this->empresaA->id,
            Fornecedor::withoutGlobalScopes()->where('nome', 'Sitio Novo')->value('empresa_id'),
        );
    }

    public function test_indicadores_contam_so_os_lotes_da_propria_empresa(): void
    {
        Lote::factory()->for($this->empresaA)->create();
        Lote::factory()->count(3)->for($this->empresaB)->create();

        $this->actingAs($this->gestorA, 'sanctum')
            ->getJson('/api/indicadores')
            ->assertOk()
            ->assertJsonPath('data.quantidade_lotes', 1);
    }

    public function test_usuario_de_outra_empresa_nao_aparece_nem_pode_ser_alterado(): void
    {
        $adminA = User::factory()->administrador()->for($this->empresaA)->create();

        $emails = collect(
            $this->actingAs($adminA, 'sanctum')->getJson('/api/usuarios')->assertOk()->json('data')
        )->pluck('email');

        $this->assertContains($this->gestorA->email, $emails);
        $this->assertNotContains($this->gestorB->email, $emails);

        $resposta = $this->actingAs($adminA, 'sanctum')
            ->getJson("/api/usuarios/{$this->gestorB->id}")
            ->assertNotFound();

        $this->assertStringContainsString('não encontrado', $resposta->json('message'));

        $this->actingAs($adminA, 'sanctum')
            ->deleteJson("/api/usuarios/{$this->gestorB->id}")
            ->assertNotFound();

        $this->assertTrue($this->gestorB->fresh()->ativo);
    }

    public function test_auditoria_mostra_so_eventos_da_propria_empresa(): void
    {
        $adminA = User::factory()->administrador()->for($this->empresaA)->create();

        $this->actingAs($this->gestorB, 'sanctum')
            ->postJson('/api/fornecedores', ['nome' => 'Fornecedor da B'])
            ->assertCreated();

        $this->assertTrue(AuditLog::withoutGlobalScopes()->where('empresa_id', $this->empresaB->id)->exists());

        $this->actingAs($adminA, 'sanctum')
            ->getJson('/api/auditoria')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_usuario_autenticado_sem_empresa_nao_enxerga_nada(): void
    {
        Produto::factory()->for($this->empresaA)->create();

        $this->actingAs(User::factory()->make(['empresa_id' => null]));

        $this->assertSame(0, Produto::count());
    }
}
