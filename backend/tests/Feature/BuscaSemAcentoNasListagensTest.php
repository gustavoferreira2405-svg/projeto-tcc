<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Expedicao;
use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuscaSemAcentoNasListagensTest extends TestCase
{
    use RefreshDatabase;

    private User $administrador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administrador = User::factory()->administrador()->create(['name' => 'Administração']);
    }

    /** @return list<mixed> */
    private function buscar(string $url, string $campo): array
    {
        return collect($this->actingAs($this->administrador, 'sanctum')->getJson($url)->assertOk()->json('data'))
            ->pluck($campo)
            ->all();
    }

    public function test_cadastros_acham_sem_acento(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Maçã']);
        Produto::factory()->create(['nome' => 'Polpa de Manga']);
        MateriaPrima::factory()->create(['nome' => 'Açúcar cristal']);
        MateriaPrima::factory()->create(['nome' => 'Água mineral']);
        Fornecedor::factory()->create(['nome' => 'Sítio São José']);
        Fornecedor::factory()->create(['nome' => 'Fazenda Boa Vista']);
        Cliente::factory()->create(['nome' => 'Lanchonete Central', 'municipio' => 'Floriano']);
        Cliente::factory()->create(['nome' => 'Sorveteria Polar', 'municipio' => 'Picos']);

        $this->assertSame(['Polpa de Maçã'], $this->buscar('/api/produtos?busca=MACA', 'nome'));
        $this->assertSame(['Açúcar cristal'], $this->buscar('/api/materias-primas?busca=acucar', 'nome'));
        $this->assertSame(['Sítio São José'], $this->buscar('/api/fornecedores?busca=sitio+jose', 'nome'));
        $this->assertSame(['Sorveteria Polar'], $this->buscar('/api/clientes?busca=pICOS', 'nome'));
    }

    public function test_recebimentos_estoque_usuarios_e_expedicoes_acham_sem_acento(): void
    {
        $limao = MateriaPrima::factory()->create(['nome' => 'Limão Taiti']);
        Recebimento::factory()->create(['materia_prima_id' => $limao->id, 'procedencia' => 'Sítio Pé de Serra']);
        Recebimento::factory()->create(['procedencia' => 'Fazenda Boa Vista']);

        $this->assertSame(['Sítio Pé de Serra'], $this->buscar('/api/recebimentos?busca=pe+de+serra', 'procedencia'));
        $this->assertSame([$limao->id], $this->buscar('/api/estoque?busca=limao', 'materia_prima_id'));

        User::factory()->funcionario()->create(['name' => 'João Araújo']);
        $this->assertSame(['João Araújo'], $this->buscar('/api/usuarios?busca=joao+araujo', 'nome'));

        $cliente = Cliente::factory()->create(['nome' => 'Mercadinho Conceição']);
        Expedicao::factory()->create(['cliente_id' => $cliente->id]);
        Expedicao::factory()->create();
        $this->assertSame([$cliente->id], $this->buscar('/api/expedicoes?busca=conceicao', 'cliente_id'));
    }

    public function test_curinga_digitado_na_busca_nao_traz_tudo(): void
    {
        Produto::factory()->create(['nome' => 'Polpa de Caju']);
        Produto::factory()->create(['nome' => 'Polpa de Goiaba']);

        $this->assertSame([], $this->buscar('/api/produtos?busca='.urlencode('%'), 'nome'));
    }
}
