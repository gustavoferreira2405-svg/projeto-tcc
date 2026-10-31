<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RastreabilidadeDestinoTest extends TestCase
{
    use RefreshDatabase;

    private User $gestor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gestor = User::factory()->gerente()->create();
    }

    private function entregar(Lote $lote, Cliente $cliente, float $quantidade, string $nota): Expedicao
    {
        $expedicao = Expedicao::factory()->create([
            'cliente_id' => $cliente->id,
            'data_expedicao' => Limites::hoje()->subDay()->toDateString(),
            'documento_fiscal' => $nota,
        ]);

        ExpedicaoItem::factory()->create([
            'expedicao_id' => $expedicao->id,
            'lote_id' => $lote->id,
            'quantidade' => $quantidade,
        ]);

        return $expedicao;
    }

    private function loteQueUsou(Recebimento $recebimento, string $codigo): Lote
    {
        $lote = Lote::factory()->create([
            'codigo_lote' => $codigo,
            'quantidade_produzida' => 100,
            'data_fabricacao' => Limites::hoje()->subDays(5)->toDateString(),
            'data_validade' => Limites::hoje()->addYear()->toDateString(),
        ]);

        LoteMateriaPrima::factory()->doRecebimento($recebimento)->create([
            'lote_id' => $lote->id,
            'quantidade_utilizada' => 160,
        ]);

        return $lote;
    }

    public function test_lote_mostra_para_onde_foi_e_quanto_sobrou(): void
    {
        $recebimento = Recebimento::factory()->create(['quantidade_recebida' => 1000]);
        $lote = $this->loteQueUsou($recebimento, 'PMA-DESTINO-1');
        $this->entregar($lote, Cliente::factory()->create(['nome' => 'Sorveteria do Parque']), 60, 'NF 10');
        $this->entregar($lote, Cliente::factory()->create(['nome' => 'Mercado Central']), 25, 'NF 11');

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-DESTINO-1')
            ->assertOk()
            ->assertJsonCount(2, 'data.destinos')
            ->assertJsonPath('data.resumo.clientes_atendidos', 2)
            ->assertJsonPath('data.resumo.quantidade_expedida', '85.0000')
            ->assertJsonPath('data.resumo.saldo_produto', '15.0000');
    }

    public function test_recall_chega_aos_clientes_que_receberam_os_lotes_atingidos(): void
    {
        $suspeito = Recebimento::factory()->create(['numero_lote' => 'MA-SUSPEITO', 'quantidade_recebida' => 1000]);
        $loteA = $this->loteQueUsou($suspeito, 'PMA-RECALL-A');
        $loteB = $this->loteQueUsou($suspeito, 'PMA-RECALL-B');

        $sorveteria = Cliente::factory()->create(['nome' => 'Sorveteria do Parque']);
        $mercado = Cliente::factory()->create(['nome' => 'Mercado Central']);
        $this->entregar($loteA, $sorveteria, 30, 'NF 20');
        $this->entregar($loteB, $sorveteria, 30, 'NF 21');
        $this->entregar($loteB, $mercado, 10, 'NF 22');

        $semRelacao = Cliente::factory()->create(['nome' => 'Cliente sem relacao']);
        $this->entregar(Lote::factory()->create(['quantidade_produzida' => 50]), $semRelacao, 5, 'NF 23');

        $resposta = $this->actingAs($this->gestor, 'sanctum')
            ->getJson("/api/rastreabilidade/jusante?recebimento_id={$suspeito->id}")
            ->assertOk()
            ->assertJsonPath('data.resumo.lotes_afetados', 2)
            ->assertJsonPath('data.resumo.clientes_atingidos', 2);

        $clientes = collect($resposta->json('data.clientes'));
        $this->assertSame(['Mercado Central', 'Sorveteria do Parque'], $clientes->pluck('cliente.nome')->all());
        $this->assertSame(['PMA-RECALL-A', 'PMA-RECALL-B'], collect($clientes[1]['lotes'])->sort()->values()->all());
    }

    public function test_consulta_por_cliente_lista_os_lotes_que_ele_recebeu(): void
    {
        $recebimento = Recebimento::factory()->create(['quantidade_recebida' => 1000]);
        $cliente = Cliente::factory()->create(['nome' => 'Sorveteria do Parque']);
        $this->entregar($this->loteQueUsou($recebimento, 'PMA-CLI-1'), $cliente, 10, 'NF 30');
        $this->entregar($this->loteQueUsou($recebimento, 'PMA-CLI-2'), $cliente, 20, 'NF 31');

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson("/api/rastreabilidade/cliente/{$cliente->id}")
            ->assertOk()
            ->assertJsonPath('data.cliente.nome', 'Sorveteria do Parque')
            ->assertJsonPath('data.resumo.lotes_recebidos', 2)
            ->assertJsonPath('data.resumo.expedicoes', 2)
            ->assertJsonCount(2, 'data.entregas');
    }

    public function test_expedicao_excluida_nao_aparece_como_destino(): void
    {
        $recebimento = Recebimento::factory()->create(['quantidade_recebida' => 1000]);
        $lote = $this->loteQueUsou($recebimento, 'PMA-EXCLUIDA');
        $this->entregar($lote, Cliente::factory()->create(), 40, 'NF 40')->delete();

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson('/api/rastreabilidade/lote/PMA-EXCLUIDA')
            ->assertOk()
            ->assertJsonCount(0, 'data.destinos')
            ->assertJsonPath('data.resumo.saldo_produto', '100.0000');
    }

    public function test_cliente_de_outra_empresa_responde_404(): void
    {
        $alheio = Cliente::factory()->for(Empresa::factory())->create();

        $this->actingAs($this->gestor, 'sanctum')
            ->getJson("/api/rastreabilidade/cliente/{$alheio->id}")
            ->assertNotFound();
    }
}
