<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AcoesNasListagensTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<int, array<string, bool>> */
    private function acoesPorId(User $usuario, string $rota): array
    {
        $linhas = $this->actingAs($usuario, 'sanctum')->getJson($rota)->assertOk()->json('data');

        return collect($linhas)->mapWithKeys(fn (array $linha) => [$linha['id'] => $linha['acoes']])->all();
    }

    public function test_funcionario_edita_so_o_proprio_lote_do_dia_ainda_nao_expedido_e_nunca_exclui(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $proprioLivre = Lote::factory()->create(['user_id' => $funcionario->id]);
        $proprioExpedido = Lote::factory()->create(['user_id' => $funcionario->id]);
        ExpedicaoItem::factory()->create(['lote_id' => $proprioExpedido->id]);
        $proprioDeOntem = Lote::factory()->create(['user_id' => $funcionario->id, 'created_at' => now()->subDay()]);
        $deOutraPessoa = Lote::factory()->create();

        $acoes = $this->acoesPorId($funcionario, '/api/lotes');

        $this->assertSame(['ver' => true, 'editar' => true, 'excluir' => false, 'etiqueta' => true], $acoes[$proprioLivre->id]);
        foreach ([$proprioExpedido, $proprioDeOntem, $deOutraPessoa] as $lote) {
            $this->assertSame(['ver' => true, 'editar' => false, 'excluir' => false, 'etiqueta' => true], $acoes[$lote->id]);
        }
    }

    public function test_funcionario_edita_so_a_propria_entrada_do_dia_ainda_nao_consumida(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $livre = Recebimento::factory()->create(['user_id' => $funcionario->id]);
        $consumida = Recebimento::factory()->create(['user_id' => $funcionario->id]);
        LoteMateriaPrima::factory()->create(['recebimento_id' => $consumida->id]);
        $deOutraPessoa = Recebimento::factory()->create();

        $acoes = $this->acoesPorId($funcionario, '/api/recebimentos');

        $this->assertTrue($acoes[$livre->id]['editar']);
        $this->assertFalse($acoes[$consumida->id]['editar']);
        $this->assertFalse($acoes[$deOutraPessoa->id]['editar']);
        $this->assertFalse(collect($acoes)->pluck('excluir')->contains(true));
    }

    public function test_funcionario_edita_so_a_propria_saida_do_dia(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $propria = Expedicao::factory()->create(['user_id' => $funcionario->id]);
        $deOutraPessoa = Expedicao::factory()->create();

        $acoes = $this->acoesPorId($funcionario, '/api/expedicoes');

        $this->assertSame(['ver' => true, 'editar' => true, 'excluir' => false], $acoes[$propria->id]);
        $this->assertSame(['ver' => true, 'editar' => false, 'excluir' => false], $acoes[$deOutraPessoa->id]);
    }

    public function test_gerente_e_administrador_editam_e_excluem_os_registros(): void
    {
        $lote = Lote::factory()->create();
        $entrada = Recebimento::factory()->create();
        $saida = Expedicao::factory()->create();

        foreach ([User::factory()->gerente()->create(), User::factory()->administrador()->create()] as $usuario) {
            $esperado = ['ver' => true, 'editar' => true, 'excluir' => true];
            $this->assertSame([...$esperado, 'etiqueta' => true], $this->acoesPorId($usuario, '/api/lotes')[$lote->id]);
            $this->assertSame([...$esperado, 'etiqueta' => true], $this->acoesPorId($usuario, '/api/recebimentos')[$entrada->id]);
            $this->assertSame($esperado, $this->acoesPorId($usuario, '/api/expedicoes')[$saida->id]);
        }
    }

    public function test_etiqueta_aparece_pelo_que_a_matriz_permite(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $lote = Lote::factory()->create();
        $entrada = Recebimento::factory()->create();

        $this->assertTrue($this->acoesPorId($funcionario, '/api/lotes')[$lote->id]['etiqueta']);
        $this->assertTrue($this->acoesPorId($funcionario, '/api/recebimentos')[$entrada->id]['etiqueta']);

        config(['permissoes.etiquetas.imprimir' => []]);

        $this->assertFalse($this->acoesPorId($funcionario, '/api/lotes')[$lote->id]['etiqueta']);
        $this->assertFalse($this->acoesPorId($funcionario, '/api/recebimentos')[$entrada->id]['etiqueta']);
        $this->actingAs($funcionario, 'sanctum')->getJson("/api/lotes/{$lote->id}")
            ->assertOk()
            ->assertJsonPath('data.acoes.etiqueta', false);
    }

    public function test_produto_e_materia_prima_com_historico_nao_oferecem_excluir(): void
    {
        $gerente = User::factory()->gerente()->create();
        $produtoUsado = Produto::factory()->create();
        Lote::factory()->create(['produto_id' => $produtoUsado->id]);
        $produtoComLoteExcluido = Produto::factory()->create();
        Lote::factory()->create(['produto_id' => $produtoComLoteExcluido->id])->delete();
        $produtoNovo = Produto::factory()->create();

        $materiaComEntrega = MateriaPrima::factory()->create();
        Recebimento::factory()->create(['materia_prima_id' => $materiaComEntrega->id]);
        $materiaNova = MateriaPrima::factory()->create();

        $produtos = $this->acoesPorId($gerente, '/api/produtos');
        $this->assertFalse($produtos[$produtoUsado->id]['excluir']);
        $this->assertFalse($produtos[$produtoComLoteExcluido->id]['excluir']);
        $this->assertTrue($produtos[$produtoNovo->id]['excluir']);
        $this->assertTrue($produtos[$produtoUsado->id]['editar']);

        $materias = $this->acoesPorId($gerente, '/api/materias-primas');
        $this->assertFalse($materias[$materiaComEntrega->id]['excluir']);
        $this->assertTrue($materias[$materiaNova->id]['excluir']);
    }

    public function test_exclusao_de_cadastro_com_historico_e_recusada_com_explicacao(): void
    {
        $gerente = User::factory()->gerente()->create();
        $produto = Produto::factory()->create();
        Lote::factory()->create(['produto_id' => $produto->id])->delete();
        $materia = MateriaPrima::factory()->create();
        Recebimento::factory()->create(['materia_prima_id' => $materia->id]);
        $cliente = Cliente::factory()->create();
        Expedicao::factory()->create(['cliente_id' => $cliente->id])->delete();

        $this->actingAs($gerente, 'sanctum')->deleteJson("/api/produtos/{$produto->id}")
            ->assertStatus(422)
            ->assertJsonPath('errors.produto.0', fn (string $m) => str_contains($m, 'não pode ser excluído'));
        $this->actingAs($gerente, 'sanctum')->deleteJson("/api/materias-primas/{$materia->id}")
            ->assertStatus(422)
            ->assertJsonPath('errors.materia_prima.0', fn (string $m) => str_contains($m, 'recebimento'));
        $this->actingAs($gerente, 'sanctum')->deleteJson("/api/clientes/{$cliente->id}")->assertStatus(422);
    }

    public function test_funcionario_so_consulta_os_cadastros(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        Produto::factory()->create();
        Fornecedor::factory()->create();
        Cliente::factory()->create();

        foreach (['/api/produtos', '/api/materias-primas', '/api/fornecedores', '/api/clientes'] as $rota) {
            foreach ($this->acoesPorId($funcionario, $rota) as $acoes) {
                $this->assertSame(['ver' => true, 'editar' => false, 'excluir' => false], $acoes);
            }
        }
    }

    public function test_usuarios_mostram_desativar_para_os_outros_e_nao_para_si_mesmo(): void
    {
        $administrador = User::factory()->administrador()->create();
        $ativo = User::factory()->funcionario()->create();
        $desativado = User::factory()->funcionario()->inativo()->create();

        $acoes = $this->acoesPorId($administrador, '/api/usuarios');

        $this->assertSame(['ver' => true, 'editar' => true, 'excluir' => false], $acoes[$administrador->id]);
        $this->assertTrue($acoes[$ativo->id]['excluir']);
        $this->assertFalse($acoes[$desativado->id]['excluir']);
    }

    /** @return int */
    private function consultasPara(User $usuario, string $rota): int
    {
        $this->app['auth']->forgetGuards();
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($usuario, 'sanctum')->getJson($rota)->assertOk();
        $total = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $total;
    }

    public function test_permissoes_por_linha_nao_fazem_uma_consulta_por_registro(): void
    {
        $funcionario = User::factory()->funcionario()->create();
        $produto = Produto::factory()->create();
        $materia = MateriaPrima::factory()->create();

        Lote::factory()->count(2)->create(['user_id' => $funcionario->id, 'produto_id' => $produto->id]);
        Recebimento::factory()->count(2)->create(['user_id' => $funcionario->id, 'materia_prima_id' => $materia->id]);
        $poucosLotes = $this->consultasPara($funcionario, '/api/lotes');
        $poucasEntradas = $this->consultasPara($funcionario, '/api/recebimentos');
        $poucosProdutos = $this->consultasPara($funcionario, '/api/produtos');

        Lote::factory()->count(8)->create(['user_id' => $funcionario->id, 'produto_id' => $produto->id]);
        Recebimento::factory()->count(8)->create(['user_id' => $funcionario->id, 'materia_prima_id' => $materia->id]);
        Produto::factory()->count(8)->create();

        $this->assertSame($poucosLotes, $this->consultasPara($funcionario, '/api/lotes'));
        $this->assertSame($poucasEntradas, $this->consultasPara($funcionario, '/api/recebimentos'));
        $this->assertSame($poucosProdutos, $this->consultasPara($funcionario, '/api/produtos'));
    }
}
