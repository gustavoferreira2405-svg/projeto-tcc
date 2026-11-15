<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Cliente;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\CamposDaAuditoria;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuditoriaLegivelTest extends TestCase
{
    use RefreshDatabase;

    private const MODELOS_FORA_DA_AUDITORIA = ['AuditLog', 'ExpedicaoItem', 'LoteMateriaPrima'];

    private User $gerente;

    private MateriaPrima $manga;

    private Fornecedor $fornecedor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerente = User::factory()->gerente()->create(['name' => 'Carlos Menezes']);
        $this->manga = MateriaPrima::factory()->create(['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg']);
        $this->fornecedor = Fornecedor::factory()->create(['nome' => 'Sitio Boa Esperanca']);
    }

    /** @return array<string, mixed> */
    private function primeiro(string $entidade, string $acao): array
    {
        return collect($this->actingAs($this->gerente, 'sanctum')->getJson("/api/auditoria?entidade={$entidade}&acao={$acao}")->assertOk()->json('data'))
            ->first();
    }

    /**
     * @param  array<int, array<string, mixed>>  $alteracoes
     * @return array<string, mixed>
     */
    private function porRotulo(array $alteracoes): array
    {
        return collect($alteracoes)->mapWithKeys(fn (array $alteracao) => [$alteracao['rotulo'] => $alteracao])->all();
    }

    private function criarRecebimento(): int
    {
        return $this->actingAs($this->gerente, 'sanctum')->postJson('/api/recebimentos', [
            'materia_prima_id' => $this->manga->id,
            'numero_lote' => 'MA-0001',
            'fornecedor_id' => $this->fornecedor->id,
            'procedencia' => 'Barras/PI',
            'quantidade_recebida' => 1250.5,
            'custo_unitario' => 2.85,
            'data_recebimento' => Limites::hoje()->toDateString(),
            'data_validade' => Limites::hoje()->addDays(20)->toDateString(),
        ])->assertCreated()->json('data.id');
    }

    public function test_todo_campo_que_a_auditoria_grava_tem_rotulo(): void
    {
        $modelos = collect(glob(app_path('Models/*.php')))
            ->map(fn (string $arquivo) => basename($arquivo, '.php'))
            ->reject(fn (string $modelo) => in_array($modelo, self::MODELOS_FORA_DA_AUDITORIA, true))
            ->sort()
            ->values()
            ->all();

        $this->assertSame($modelos, collect(CamposDaAuditoria::entidades())->sort()->values()->all());

        foreach ($modelos as $modelo) {
            $tabela = (new ("App\\Models\\{$modelo}"))->getTable();

            foreach (Schema::getColumnListing($tabela) as $coluna) {
                if (CamposDaAuditoria::fora($coluna)) {
                    continue;
                }

                $this->assertNotNull(
                    CamposDaAuditoria::rotulo($modelo, $coluna),
                    "{$modelo}.{$coluna} aparece sem rótulo na Auditoria. Dê um rótulo em CamposDaAuditoria ou ponha a coluna em CamposDaAuditoria::FORA.",
                );
            }
        }

        foreach (['_nomes', 'materias_primas', 'itens', 'id', 'empresa_id', 'created_at', 'updated_at', 'deleted_at', 'password', 'remember_token'] as $chave) {
            $this->assertTrue(CamposDaAuditoria::fora($chave), "{$chave} não pode aparecer como campo");
        }
    }

    public function test_os_ids_aparecem_com_os_nomes_do_momento(): void
    {
        $this->criarRecebimento();
        $this->fornecedor->update(['nome' => 'Sitio Boa Esperanca Ltda']);
        $this->manga->update(['nome' => 'Manga Palmer']);

        $campos = $this->porRotulo($this->primeiro('Recebimento', 'criou')['alteracoes']);

        $this->assertSame('Manga Tommy in natura', $campos['Matéria-prima']['para']);
        $this->assertSame('Sitio Boa Esperanca', $campos['Fornecedor']['para']);
        $this->assertSame('Carlos Menezes', $campos['Registrado por']['para']);
        $this->assertArrayHasKey('_nomes', AuditLog::where('entidade', 'Recebimento')->sole()->dados_novos);
    }

    public function test_registro_antigo_mostra_o_nome_de_hoje_e_o_cadastro_excluido(): void
    {
        $produto = Produto::factory()->create(['nome' => 'Polpa de Caju']);

        AuditLog::create([
            'empresa_id' => $this->gerente->empresa_id,
            'user_id' => $this->gerente->id,
            'acao' => 'criou',
            'entidade' => 'Lote',
            'entidade_id' => 7,
            'dados_novos' => ['codigo_lote' => 'PCA-20260901-001', 'produto_id' => $produto->id, 'user_id' => $this->gerente->id],
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);
        AuditLog::create([
            'empresa_id' => $this->gerente->empresa_id,
            'user_id' => $this->gerente->id,
            'acao' => 'criou',
            'entidade' => 'Recebimento',
            'entidade_id' => 90,
            'dados_novos' => ['codigo' => 'ENT-20261016-001', 'materia_prima_id' => $this->manga->id, 'fornecedor_id' => 999999, 'quantidade_recebida' => '90.0000'],
            'ip' => '127.0.0.1',
            'created_at' => now(),
        ]);

        $lote = $this->porRotulo($this->primeiro('Lote', 'criou')['alteracoes']);
        $this->assertSame('Polpa de Caju', $lote['Produto']['para']);
        $this->assertSame('Carlos Menezes', $lote['Registrado por']['para']);

        $recebimento = $this->porRotulo($this->primeiro('Recebimento', 'criou')['alteracoes']);
        $this->assertSame('fornecedor excluído (#999999)', $recebimento['Fornecedor']['para']);
        $this->assertSame('90 kg', $recebimento['Quantidade recebida']['para']);
    }

    public function test_valores_no_formato_brasileiro(): void
    {
        $this->criarRecebimento();
        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/materias-primas', [
            'nome' => 'Acucar cristal',
            'unidade_medida' => 'kg',
            'custo_unitario_referencia' => 4.2,
            'estoque_minimo' => 1250.5,
            'ativo' => true,
        ])->assertCreated();
        $admin = User::factory()->administrador()->create();
        $this->actingAs($admin, 'sanctum')->postJson('/api/usuarios', [
            'name' => 'Joana Batista',
            'email' => 'joana@exemplo.com.br',
            'role' => 'gerente',
            'password' => 'senha-de-teste-1',
            'password_confirmation' => 'senha-de-teste-1',
        ])->assertCreated();

        $recebimento = $this->porRotulo($this->primeiro('Recebimento', 'criou')['alteracoes']);
        $this->assertSame('1.250,5 kg', $recebimento['Quantidade recebida']['para']);
        $this->assertSame('R$ 2,85 por kg', $recebimento['Preço pago por unidade']['para']);
        $this->assertSame(Limites::hoje()->format('d/m/Y'), $recebimento['Data do recebimento']['para']);

        $materiaPrima = $this->porRotulo($this->primeiro('MateriaPrima', 'criou')['alteracoes']);
        $this->assertSame('R$ 4,20 por kg', $materiaPrima['Custo de referência']['para']);
        $this->assertSame('1.250,5 kg', $materiaPrima['Estoque mínimo']['para']);
        $this->assertSame('sim', $materiaPrima['Ativa']['para']);

        $usuario = $this->porRotulo($this->primeiro('User', 'criou')['alteracoes']);
        $this->assertSame('Gerente', $usuario['Nível de acesso']['para']);
        $this->assertSame('joana@exemplo.com.br', $usuario['E-mail']['para']);
    }

    public function test_o_titulo_mostra_o_codigo_ou_o_nome(): void
    {
        $id = $this->criarRecebimento();
        $produto = Produto::factory()->create(['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg']);
        $cliente = Cliente::factory()->create(['nome' => 'Mercado Bom Preço']);
        $lote = Lote::factory()->create([
            'produto_id' => $produto->id,
            'quantidade_produzida' => 100,
            'data_fabricacao' => Limites::hoje()->subDays(3)->toDateString(),
            'data_validade' => Limites::hoje()->addYear()->toDateString(),
        ]);
        $expedicao = $this->actingAs($this->gerente, 'sanctum')->postJson('/api/expedicoes', [
            'cliente_id' => $cliente->id,
            'data_expedicao' => Limites::hoje()->toDateString(),
            'itens' => [['lote_id' => $lote->id, 'quantidade' => 20]],
        ])->assertCreated()->json('data.id');
        $this->actingAs($this->gerente, 'sanctum')->postJson('/api/produtos', ['nome' => 'Polpa de Caja', 'unidade_medida' => 'kg'])->assertCreated();

        $this->assertSame(Recebimento::find($id)->codigo, $this->primeiro('Recebimento', 'criou')['titulo']);
        $this->assertSame("#{$expedicao}, Mercado Bom Preço", $this->primeiro('Expedicao', 'criou')['titulo']);
        $this->assertSame('Polpa de Caja', $this->primeiro('Produto', 'criou')['titulo']);
    }

    public function test_os_nomes_nao_custam_uma_consulta_por_linha(): void
    {
        $consultas = function (int $quantos): int {
            for ($i = 0; $i < $quantos; $i++) {
                AuditLog::create([
                    'empresa_id' => $this->gerente->empresa_id,
                    'user_id' => $this->gerente->id,
                    'acao' => 'criou',
                    'entidade' => 'Recebimento',
                    'entidade_id' => 1000 + $i,
                    'dados_novos' => [
                        'materia_prima_id' => MateriaPrima::factory()->create()->id,
                        'fornecedor_id' => Fornecedor::factory()->create()->id,
                        'user_id' => $this->gerente->id,
                    ],
                    'ip' => '127.0.0.1',
                    'created_at' => now(),
                ]);
            }

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria')->assertOk();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };

        $comTres = $consultas(3);
        $comQuinze = $consultas(12);

        $this->assertSame($comTres, $comQuinze);
    }

    public function test_chaves_que_nao_sao_colunas_nao_viram_campos(): void
    {
        $produto = Produto::factory()->create(['nome' => 'Polpa de Manga', 'unidade_medida' => 'kg']);
        $recebimento = Recebimento::factory()->create([
            'materia_prima_id' => $this->manga->id,
            'quantidade_recebida' => 1000,
            'data_recebimento' => Limites::hoje()->subDays(2)->toDateString(),
            'data_validade' => Limites::hoje()->addMonth()->toDateString(),
        ]);
        $dados = fn (float $quantidade) => [
            'produto_id' => $produto->id,
            'quantidade_produzida' => 30,
            'data_fabricacao' => Limites::hoje()->toDateString(),
            'materias_primas' => [['recebimento_id' => $recebimento->id, 'quantidade_utilizada' => $quantidade, 'principal' => true]],
        ];

        $id = $this->actingAs($this->gerente, 'sanctum')->postJson('/api/lotes', $dados(50))->assertCreated()->json('data.id');
        $this->actingAs($this->gerente, 'sanctum')->putJson("/api/lotes/{$id}", $dados(60))->assertOk();
        $this->actingAs($this->gerente, 'sanctum')->deleteJson("/api/lotes/{$id}")->assertNoContent();

        $campos = collect($this->actingAs($this->gerente, 'sanctum')->getJson('/api/auditoria?entidade=Lote')->assertOk()->json('data'))
            ->flatMap(fn (array $registro) => array_column($registro['alteracoes'], 'campo'))
            ->unique()
            ->all();

        foreach (['_nomes', 'materias_primas', 'itens', 'id', 'empresa_id', 'created_at', 'updated_at', 'deleted_at'] as $chave) {
            $this->assertNotContains($chave, $campos);
        }
        $this->assertContains('produto_id', $campos);
    }
}
