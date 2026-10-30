<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\ConteudoDaEtiqueta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LeituraDeEtiquetaTest extends TestCase
{
    use RefreshDatabase;

    private User $gerente;

    private User $funcionario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create();
        $this->funcionario = User::factory()->funcionario()->create();
    }

    /** @param  array<string, mixed>  $parametros */
    private function ler(array $parametros, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->funcionario, 'sanctum')
            ->getJson('/api/etiquetas/leitura?'.http_build_query($parametros));
    }

    private function etiqueta(Recebimento|Lote $registro): string
    {
        return ConteudoDaEtiqueta::montar(
            $registro->empresa_id,
            $registro instanceof Lote ? $registro->codigo_lote : $registro->codigo,
        );
    }

    /** @param  array<string, mixed>  $atributos */
    private function recebimento(array $atributos = []): Recebimento
    {
        return Recebimento::factory()->comQuantidade(100)->create([
            'numero_lote' => 'MA-001',
            'data_recebimento' => '2026-09-12',
            'data_validade' => '2026-12-31',
            ...$atributos,
        ]);
    }

    /** @param  array<string, mixed>  $atributos */
    private function lote(array $atributos = []): Lote
    {
        return Lote::factory()->create([
            'codigo_lote' => 'PAC-20260917-001',
            'quantidade_produzida' => 80,
            'data_fabricacao' => '2026-09-17',
            'data_validade' => '2026-12-31',
            ...$atributos,
        ]);
    }

    private function consumir(Recebimento $recebimento, float $quantidade): Lote
    {
        $lote = Lote::factory()->create();
        LoteMateriaPrima::factory()->create([
            'lote_id' => $lote->id,
            'recebimento_id' => $recebimento->id,
            'materia_prima_id' => $recebimento->materia_prima_id,
            'quantidade_utilizada' => $quantidade,
        ]);

        return $lote;
    }

    private function expedir(Lote $lote, float $quantidade): Expedicao
    {
        $expedicao = Expedicao::factory()->create();
        ExpedicaoItem::factory()->create(['expedicao_id' => $expedicao->id, 'lote_id' => $lote->id, 'quantidade' => $quantidade]);

        return $expedicao;
    }

    public function test_recebimento_lido_no_registro_do_lote_vem_igual_ao_item_das_opcoes(): void
    {
        $recebimento = $this->recebimento(['custo_unitario' => 2.5]);
        $this->consumir($recebimento, 30);

        foreach ([$this->gerente, $this->funcionario] as $usuario) {
            $lido = $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote', 'data' => '2026-10-01'], $usuario)
                ->assertOk()
                ->assertJsonPath('tipo', 'recebimento')
                ->assertJsonPath('registro.id', $recebimento->id)
                ->assertJsonPath('registro.codigo', 'ENT-20260912-001')
                ->assertJsonPath('registro.saldo', '70.0000')
                ->json('registro');

            $daLista = $this->actingAs($usuario, 'sanctum')
                ->getJson("/api/recebimentos/opcoes?id={$recebimento->id}")
                ->json('data.0');

            $this->assertSame($daLista, $lido);
        }
    }

    public function test_custo_so_sai_para_quem_ve_custos(): void
    {
        $conteudo = $this->etiqueta($this->recebimento(['custo_unitario' => 2.5]));

        $this->ler(['conteudo' => $conteudo, 'uso' => 'lote'], $this->gerente)
            ->assertOk()
            ->assertJsonPath('registro.custo_unitario', '2.5000');

        foreach (['lote', 'rastreabilidade'] as $uso) {
            $this->ler(['conteudo' => $conteudo, 'uso' => $uso], $this->funcionario)
                ->assertOk()
                ->assertJsonMissingPath('registro.custo_unitario');
        }
    }

    public function test_lote_lido_na_expedicao_vem_igual_ao_item_das_opcoes(): void
    {
        $lote = $this->lote();
        $this->expedir($lote, 20);

        $lido = $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'expedicao', 'data' => '2026-10-01'])
            ->assertOk()
            ->assertJsonPath('tipo', 'lote')
            ->assertJsonPath('registro.id', $lote->id)
            ->assertJsonPath('registro.codigo_lote', 'PAC-20260917-001')
            ->assertJsonPath('registro.saldo', '60.0000')
            ->json('registro');

        $daLista = $this->actingAs($this->funcionario, 'sanctum')
            ->getJson("/api/lotes/opcoes?id={$lote->id}")
            ->json('data.0');

        $this->assertSame($daLista, $lido);
    }

    public function test_qr_code_de_nota_fiscal_link_ou_texto_nao_e_etiqueta_do_sistema(): void
    {
        $recebimento = $this->recebimento();

        $conteudos = [
            'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=43261014200166000187650010000000071234567890|2|1|1|3F2A9C0D4E5B6A7980C1D2E3F4A5B6C7D8E9F0A1',
            '43261014200166000187550010000000071234567890',
            "https://www.exemplo.com.br/etiqueta/{$recebimento->codigo}",
            "GPROD2:{$recebimento->empresa_id}:{$recebimento->codigo}",
            'Polpa de manga',
        ];

        foreach ($conteudos as $conteudo) {
            foreach (['lote', 'expedicao', 'rastreabilidade'] as $uso) {
                $this->ler(['conteudo' => $conteudo, 'uso' => $uso])
                    ->assertUnprocessable()
                    ->assertExactJson(['message' => 'Este QR Code não é uma etiqueta do sistema.', 'motivo' => 'nao_e_etiqueta']);
            }
        }
    }

    public function test_etiqueta_de_outra_empresa_nao_abre_o_registro_de_mesmo_codigo_nesta(): void
    {
        $outra = Empresa::factory()->create();
        $daCasa = $this->recebimento();
        $daOutra = Recebimento::factory()->for($outra)->comQuantidade(100)->create(['data_recebimento' => '2026-09-12']);
        $loteDaCasa = $this->lote();
        $loteDaOutra = Lote::factory()->for($outra)->create(['codigo_lote' => $loteDaCasa->codigo_lote]);

        $this->assertSame($daCasa->codigo, $daOutra->codigo);

        foreach ([$daOutra, $loteDaOutra] as $registro) {
            $this->ler(['conteudo' => $this->etiqueta($registro), 'uso' => 'rastreabilidade'], $this->gerente)
                ->assertNotFound()
                ->assertExactJson(['message' => 'Etiqueta não encontrada nesta empresa.', 'motivo' => 'nao_encontrada']);
        }

        $soNaOutra = Recebimento::factory()->for($outra)->create(['data_recebimento' => '2026-09-13']);

        $this->ler(['conteudo' => $soNaOutra->codigo, 'uso' => 'rastreabilidade'], $this->gerente)
            ->assertNotFound()
            ->assertJsonPath('motivo', 'nao_encontrada');
    }

    public function test_codigo_que_nao_existe_nesta_empresa_ou_foi_excluido(): void
    {
        $recebimento = $this->recebimento();
        $lote = $this->lote();
        $conteudos = [$this->etiqueta($recebimento), $this->etiqueta($lote), 'ENT-20260101-999', 'PAC-20260101-999'];

        $recebimento->delete();
        $lote->delete();

        foreach ($conteudos as $conteudo) {
            $this->ler(['conteudo' => $conteudo, 'uso' => 'rastreabilidade'])
                ->assertNotFound()
                ->assertExactJson(['message' => 'Etiqueta não encontrada nesta empresa.', 'motivo' => 'nao_encontrada']);
        }
    }

    public function test_etiqueta_do_tipo_errado_para_a_tela(): void
    {
        $this->ler(['conteudo' => $this->etiqueta($this->lote()), 'uso' => 'lote'])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'Esta é a etiqueta de um lote de produção. Aqui, leia a etiqueta do recebimento da matéria-prima.',
                'motivo' => 'tipo_errado',
            ]);

        $this->ler(['conteudo' => $this->etiqueta($this->recebimento()), 'uso' => 'expedicao'])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'Esta é a etiqueta de um recebimento de matéria-prima. Aqui, leia a etiqueta do lote de produção.',
                'motivo' => 'tipo_errado',
            ]);
    }

    public function test_sem_saldo_no_registro_do_lote_e_na_expedicao(): void
    {
        $recebimento = $this->recebimento();
        $this->consumir($recebimento, 100);
        $lote = $this->lote();
        $this->expedir($lote, 80);

        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'O recebimento ENT-20260912-001 está sem saldo.', 'motivo' => 'sem_saldo']);

        $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'expedicao'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'O lote PAC-20260917-001 está sem saldo.', 'motivo' => 'sem_saldo']);
    }

    public function test_recebimento_sem_quantidade_pede_a_quantidade_no_registro_do_lote(): void
    {
        $recebimento = Recebimento::factory()->semQuantidade()->create([
            'data_recebimento' => '2026-09-12',
            'data_validade' => '2026-09-20',
        ]);

        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote', 'data' => '2026-09-21'])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'O recebimento ENT-20260912-001 está sem a quantidade recebida. Informe a quantidade no recebimento para usá-lo no lote.',
                'motivo' => 'sem_saldo',
            ]);

        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'rastreabilidade'])
            ->assertOk()
            ->assertJsonPath('registro.saldo', null);
    }

    public function test_vencido_na_data_da_tela(): void
    {
        $recebimento = $this->recebimento(['data_validade' => '2026-09-20']);
        $lote = $this->lote(['data_validade' => '2026-09-20']);

        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote', 'data' => '2026-09-21'])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'O recebimento ENT-20260912-001 venceu em 20/09/2026, antes da data de fabricação.',
                'motivo' => 'vencido',
            ]);

        $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'expedicao', 'data' => '2026-09-21'])
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'O lote PAC-20260917-001 venceu em 20/09/2026, antes da data da expedição.',
                'motivo' => 'vencido',
            ]);

        foreach (['2026-09-20', null] as $data) {
            $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote', 'data' => $data])->assertOk();
            $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'expedicao', 'data' => $data])->assertOk();
        }
    }

    public function test_segue_a_ordem_da_tabela(): void
    {
        $outra = Empresa::factory()->create();
        $loteDaOutra = Lote::factory()->for($outra)->create(['codigo_lote' => 'PGO-20260917-001']);
        $loteSemSaldo = $this->lote();
        $this->expedir($loteSemSaldo, 80);
        $recebimento = $this->recebimento(['data_validade' => '2026-09-20']);
        $this->consumir($recebimento, 100);

        $this->ler(['conteudo' => $this->etiqueta($loteDaOutra), 'uso' => 'lote'])->assertJsonPath('motivo', 'nao_encontrada');
        $this->ler(['conteudo' => $this->etiqueta($loteSemSaldo), 'uso' => 'lote'])->assertJsonPath('motivo', 'tipo_errado');
        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote', 'data' => '2026-09-21'])
            ->assertJsonPath('motivo', 'sem_saldo');
    }

    public function test_na_edicao_conta_o_que_o_proprio_registro_ja_usa(): void
    {
        $recebimento = $this->recebimento(['quantidade_recebida' => 50]);
        $loteEmEdicao = $this->consumir($recebimento, 50);
        $lote = $this->lote(['quantidade_produzida' => 60]);
        $expedicaoEmEdicao = $this->expedir($lote, 60);

        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote'])->assertJsonPath('motivo', 'sem_saldo');
        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'lote', 'lote_id' => $loteEmEdicao->id])
            ->assertOk()
            ->assertJsonPath('registro.saldo', '50.0000');

        $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'expedicao'])->assertJsonPath('motivo', 'sem_saldo');
        $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'expedicao', 'expedicao_id' => $expedicaoEmEdicao->id])
            ->assertOk()
            ->assertJsonPath('registro.saldo', '60.0000');
    }

    public function test_rastreabilidade_abre_registro_sem_saldo_e_vencido(): void
    {
        $recebimento = $this->recebimento(['data_validade' => '2026-09-20']);
        $this->consumir($recebimento, 100);
        $lote = $this->lote(['data_validade' => '2026-09-20']);
        $this->expedir($lote, 80);

        $this->ler(['conteudo' => $this->etiqueta($recebimento), 'uso' => 'rastreabilidade', 'data' => '2026-10-29'])
            ->assertOk()
            ->assertJsonPath('tipo', 'recebimento')
            ->assertJsonPath('registro.saldo', '0.0000');

        $this->ler(['conteudo' => $this->etiqueta($lote), 'uso' => 'rastreabilidade', 'data' => '2026-10-29'])
            ->assertOk()
            ->assertJsonPath('tipo', 'lote')
            ->assertJsonPath('registro.saldo', '0.0000');
    }

    public function test_codigo_digitado_em_minusculas_sem_hifen_ou_com_espacos(): void
    {
        $recebimento = $this->recebimento();
        $lote = $this->lote();

        foreach (['ent-20260912-001', 'ENT20260912001', 'ent 20260912 001', '  ENT-20260912-001  '] as $digitado) {
            $this->ler(['conteudo' => $digitado, 'uso' => 'lote'])
                ->assertOk()
                ->assertJsonPath('registro.id', $recebimento->id);
        }

        foreach (['pac-20260917-001', 'PAC20260917001', 'pac 20260917 001'] as $digitado) {
            $this->ler(['conteudo' => $digitado, 'uso' => 'expedicao'])
                ->assertOk()
                ->assertJsonPath('registro.id', $lote->id);
        }
    }

    public function test_os_tres_niveis_leem(): void
    {
        $recebimento = $this->etiqueta($this->recebimento());
        $lote = $this->etiqueta($this->lote());

        foreach ([$this->funcionario, $this->gerente, User::factory()->administrador()->create()] as $usuario) {
            $this->ler(['conteudo' => $recebimento, 'uso' => 'lote'], $usuario)->assertOk();
            $this->ler(['conteudo' => $lote, 'uso' => 'expedicao'], $usuario)->assertOk();
            $this->ler(['conteudo' => $lote, 'uso' => 'rastreabilidade'], $usuario)->assertOk();
        }
    }

    public function test_obedece_a_matriz_de_permissoes(): void
    {
        $recebimento = $this->etiqueta($this->recebimento());
        $lote = $this->etiqueta($this->lote());

        $casos = [
            'etiquetas.ler' => [['lote', $recebimento], ['expedicao', $lote], ['rastreabilidade', $lote]],
            'lotes.registrar' => [['lote', $recebimento]],
            'saidas.registrar' => [['expedicao', $lote]],
            'rastreabilidade.consultar' => [['rastreabilidade', $lote]],
            'entradas.consultar' => [['lote', $recebimento], ['rastreabilidade', $recebimento]],
            'lotes.consultar' => [['expedicao', $lote], ['rastreabilidade', $lote]],
        ];

        foreach ($casos as $permissao => $leituras) {
            config(["permissoes.{$permissao}" => []]);

            foreach ($leituras as [$uso, $conteudo]) {
                $this->ler(['conteudo' => $conteudo, 'uso' => $uso], $this->gerente)->assertForbidden();
            }

            config(['permissoes' => require config_path('permissoes.php')]);
        }

        config(['permissoes.lotes.registrar' => []]);

        $this->ler(['conteudo' => $lote, 'uso' => 'rastreabilidade'], $this->gerente)->assertOk();
    }

    public function test_valida_os_parametros(): void
    {
        $outra = Empresa::factory()->create();
        $loteDaOutra = Lote::factory()->for($outra)->create();
        $expedicaoDaOutra = Expedicao::factory()->for($outra)->create();

        $this->ler(['uso' => 'lote'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.conteudo.0', 'Leia a etiqueta ou digite o código.');
        $this->ler(['conteudo' => str_repeat('A', ConteudoDaEtiqueta::TAMANHO_MAXIMO + 1), 'uso' => 'lote'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.conteudo.0', 'Este QR Code não é uma etiqueta do sistema.');

        $this->ler(['conteudo' => 'ENT-20260912-001'])->assertJsonValidationErrors('uso');
        $this->ler(['conteudo' => 'ENT-20260912-001', 'uso' => 'estoque'])->assertJsonValidationErrors('uso');
        $this->ler(['conteudo' => 'ENT-20260912-001', 'uso' => 'lote', 'data' => 'ontem'])->assertJsonValidationErrors('data');
        $this->ler(['conteudo' => 'ENT-20260912-001', 'uso' => 'lote', 'lote_id' => $loteDaOutra->id])
            ->assertJsonValidationErrors('lote_id');
        $this->ler(['conteudo' => 'PAC-20260917-001', 'uso' => 'expedicao', 'expedicao_id' => $expedicaoDaOutra->id])
            ->assertJsonValidationErrors('expedicao_id');
    }

    public function test_sem_login_responde_401(): void
    {
        $this->getJson('/api/etiquetas/leitura?conteudo=ENT-20260912-001&uso=lote')->assertUnauthorized();
    }

    public function test_rota_tem_limite_de_leituras_por_minuto(): void
    {
        $rota = Route::getRoutes()->match(Request::create('/api/etiquetas/leitura'));

        $this->assertContains('throttle:60,1,etiquetas-leitura', $rota->gatherMiddleware());
        $this->assertContains('permissao:etiquetas.ler', $rota->gatherMiddleware());
    }
}
