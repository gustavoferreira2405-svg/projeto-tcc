<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpresaApiTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create(['cnpj' => '11222333000181']);
    }

    /** @return array<string, mixed> */
    private function dados(array $sobrescrever = []): array
    {
        return array_replace([
            'razao_social' => 'Polpa do Vale Agroindústria Ltda',
            'nome_fantasia' => 'Polpa do Vale',
            'cnpj' => '11.222.333/0001-81',
            'cep' => '64120-000',
            'logradouro' => 'Rodovia PI-112',
            'numero' => 'km 8',
            'bairro' => 'Zona Rural',
            'municipio' => 'União',
            'uf' => 'PI',
            'registro_orgao' => 'MAPA',
            'registro_numero' => 'PI-001234',
        ], $sobrescrever);
    }

    public function test_qualquer_perfil_ve_os_dados_da_propria_empresa(): void
    {
        $operador = User::factory()->funcionario()->for($this->empresa)->create();

        $this->actingAs($operador, 'sanctum')
            ->getJson('/api/empresa')
            ->assertOk()
            ->assertJsonPath('data.cnpj_formatado', '11.222.333/0001-81');
    }

    public function test_so_o_administrador_altera_os_dados(): void
    {
        $gestor = User::factory()->gerente()->for($this->empresa)->create();
        $admin = User::factory()->administrador()->for($this->empresa)->create();

        $this->actingAs($gestor, 'sanctum')
            ->putJson('/api/empresa', $this->dados())
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/empresa', $this->dados(['responsavel_tecnico' => 'Marta Lima']))
            ->assertOk()
            ->assertJsonPath('data.responsavel_tecnico', 'Marta Lima')
            ->assertJsonPath('data.cep', '64120000')
            ->assertJsonPath('data.registro_formatado', 'MAPA PI-001234');

        $this->assertTrue(AuditLog::where('entidade', 'Empresa')->where('acao', 'atualizou')->exists());
    }

    public function test_nao_pode_assumir_o_cnpj_de_outra_empresa(): void
    {
        Empresa::factory()->create(['cnpj' => '11444777000161']);
        $admin = User::factory()->administrador()->for($this->empresa)->create();

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/empresa', $this->dados(['cnpj' => '11.444.777/0001-61']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('cnpj');
    }
}
