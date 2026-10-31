<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportacaoNfeTest extends TestCase
{
    use RefreshDatabase;

    private const CHAVE = '22261034567890000112550010000048711123456781';

    private Empresa $empresa;

    private User $gerente;

    private MateriaPrima $manga;

    private MateriaPrima $acerola;

    private MateriaPrima $embalagem;

    private Fornecedor $cooperativa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::factory()->create([
            'razao_social' => 'Polpa do Vale Agroindústria Ltda',
            'cnpj' => '11222333000181',
        ]);

        $this->gerente = User::factory()->gerente()->for($this->empresa)->create();

        $this->manga = MateriaPrima::factory()->for($this->empresa)->create(['nome' => 'Manga Tommy in natura', 'unidade_medida' => 'kg']);
        $this->acerola = MateriaPrima::factory()->for($this->empresa)->create(['nome' => 'Acerola in natura', 'unidade_medida' => 'kg']);
        $this->embalagem = MateriaPrima::factory()->for($this->empresa)->create(['nome' => 'Embalagem plastica 1kg', 'unidade_medida' => 'un']);

        $this->cooperativa = Fornecedor::factory()->for($this->empresa)->create([
            'nome' => 'Cooperativa dos Fruticultores do Vale',
            'documento' => '34.567.890/0001-12',
        ]);
    }

    /** @param  array<string, mixed>  $opcoes */
    private function xml(array $opcoes = []): string
    {
        $o = array_replace([
            'emitente' => ['CNPJ', '34567890000112', 'Cooperativa dos Fruticultores do Vale', 'Altos', 'PI'],
            'destinatario' => ['CNPJ', '11222333000181', 'Polpa do Vale Agroindustria Ltda', 'Uniao', 'PI'],
            'tipo' => '1',
            'modelo' => '55',
            'itens' => [
                ['MANGA TOMMY ATKINS IN NATURA', 'KG', '850.0000', '2.9000', [['MA-202610-221', '850.000', '2026-10-03', '2026-10-20']]],
                ['ACEROLA IN NATURA CX 10KG', 'CX', '30.0000', '52.0000', [['AC-202610-087', '30.000', '2026-10-04', '2026-10-12']]],
                ['EMBALAGEM PLASTICA POTE 1KG', 'UN', '1000.0000', '0.3800', []],
            ],
        ], $opcoes);

        $participante = fn (string $grupo, string $endereco, array $p) => "<{$grupo}><{$p[0]}>{$p[1]}</{$p[0]}><xNome>{$p[2]}</xNome>"
            ."<{$endereco}><xLgr>Rua A</xLgr><nro>10</nro><xMun>{$p[3]}</xMun><UF>{$p[4]}</UF></{$endereco}></{$grupo}>";

        $itens = '';
        foreach ($o['itens'] as $i => [$descricao, $unidade, $quantidade, $valor, $rastros]) {
            $rastro = implode('', array_map(
                fn (array $r) => "<rastro><nLote>{$r[0]}</nLote><qLote>{$r[1]}</qLote><dFab>{$r[2]}</dFab><dVal>{$r[3]}</dVal></rastro>",
                $rastros,
            ));
            $total = number_format((float) $quantidade * (float) $valor, 2, '.', '');
            $numero = $i + 1;
            $itens .= "<det nItem=\"{$numero}\"><prod><cProd>{$numero}0</cProd><xProd>{$descricao}</xProd><NCM>08045020</NCM>"
                ."<uCom>{$unidade}</uCom><qCom>{$quantidade}</qCom><vUnCom>{$valor}</vUnCom><vProd>{$total}</vProd>{$rastro}</prod></det>";
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00"><NFe><infNFe Id="NFe'.self::CHAVE.'" versao="4.00">'
            ."<ide><cUF>22</cUF><mod>{$o['modelo']}</mod><serie>1</serie><nNF>4871</nNF><dhEmi>2026-10-05T09:12:00-03:00</dhEmi><tpNF>{$o['tipo']}</tpNF></ide>"
            .$participante('emit', 'enderEmit', $o['emitente'])
            .$participante('dest', 'enderDest', $o['destinatario'])
            .$itens
            .'</infNFe></NFe><protNFe versao="4.00"><infProt><chNFe>'.self::CHAVE.'</chNFe></infProt></protNFe></nfeProc>';
    }

    private function lerNota(string $xml, ?User $usuario = null, string $nome = 'nota.xml')
    {
        return $this->actingAs($usuario ?? $this->gerente, 'sanctum')
            ->post('/api/recebimentos/nfe/leitura', [
                'arquivo' => UploadedFile::fake()->createWithContent($nome, $xml),
            ], ['Accept' => 'application/json']);
    }

    /** @param  array<string, mixed>  $extras */
    private function importacao(array $extras = []): array
    {
        return array_replace([
            'fornecedor_id' => $this->cooperativa->id,
            'documento_fiscal' => 'NF-e 4871',
            'chave_nfe' => self::CHAVE,
            'data_recebimento' => Limites::hoje()->toDateString(),
            'itens' => [
                [
                    'materia_prima_id' => $this->manga->id,
                    'numero_lote' => 'MA-202610-221',
                    'procedencia' => 'Cooperativa dos Fruticultores do Vale - Altos/PI',
                    'quantidade_recebida' => 850,
                    'custo_unitario' => 2.9,
                    'data_validade' => Limites::hoje()->addDays(15)->toDateString(),
                ],
                [
                    'materia_prima_id' => $this->acerola->id,
                    'numero_lote' => 'AC-202610-087',
                    'procedencia' => 'Cooperativa dos Fruticultores do Vale - Altos/PI',
                    'quantidade_recebida' => 300,
                    'custo_unitario' => 5.2,
                    'observacoes' => 'Na nota: 30 CX a R$ 52,00. 1 CX = 10 kg.',
                ],
            ],
        ], $extras);
    }

    public function test_le_a_nota_e_monta_a_previa_sem_gravar_nada(): void
    {
        $this->lerNota($this->xml())
            ->assertOk()
            ->assertJsonPath('data.nota.chave', self::CHAVE)
            ->assertJsonPath('data.nota.documento_fiscal', 'NF-e 4871')
            ->assertJsonPath('data.nota.data_emissao', '2026-10-05')
            ->assertJsonPath('data.fornecedor.documento', '34.567.890/0001-12')
            ->assertJsonPath('data.fornecedor.cadastrado.id', $this->cooperativa->id)
            ->assertJsonPath('data.procedencia_sugerida', 'Cooperativa dos Fruticultores do Vale - Altos/PI')
            ->assertJsonPath('data.ja_importada', null)
            ->assertJsonCount(3, 'data.itens')
            ->assertJsonPath('data.itens.0.lote', 'MA-202610-221')
            ->assertJsonPath('data.itens.0.data_validade', '2026-10-20')
            ->assertJsonPath('data.itens.0.unidade_equivalente', 'kg')
            ->assertJsonPath('data.itens.0.materia_prima_sugerida', $this->manga->id)
            ->assertJsonPath('data.itens.1.unidade_equivalente', 'cx')
            ->assertJsonPath('data.itens.1.materia_prima_sugerida', $this->acerola->id)
            ->assertJsonPath('data.itens.2.lote', null)
            ->assertJsonPath('data.itens.2.materia_prima_sugerida', $this->embalagem->id);

        $this->assertSame(0, Recebimento::count());
    }

    public function test_item_com_dois_lotes_vira_duas_linhas(): void
    {
        $xml = $this->xml(['itens' => [
            ['MANGA TOMMY', 'KG', '500.0000', '3.0000', [
                ['MA-1', '300.000', '2026-10-01', '2026-10-20'],
                ['MA-2', '200.000', '2026-10-02', '2026-10-21'],
            ]],
        ]]);

        $this->lerNota($xml)
            ->assertOk()
            ->assertJsonCount(2, 'data.itens')
            ->assertJsonPath('data.itens.0.lote', 'MA-1')
            ->assertJsonPath('data.itens.0.quantidade', 300)
            ->assertJsonPath('data.itens.1.lote', 'MA-2')
            ->assertJsonPath('data.itens.1.valor_total', 600);
    }

    public function test_arquivo_que_nao_e_nfe_e_recusado(): void
    {
        $this->lerNota('<html><body>nota</body></html>')
            ->assertStatus(422)
            ->assertJsonValidationErrors('arquivo');

        $this->lerNota('isto nao e xml')
            ->assertStatus(422)
            ->assertJsonValidationErrors('arquivo');

        $this->lerNota('%PDF-1.4', nome: 'nota.pdf')
            ->assertStatus(422)
            ->assertJsonValidationErrors('arquivo');

        $this->lerNota($this->xml(['modelo' => '65']))
            ->assertStatus(422)
            ->assertJsonPath('errors.arquivo.0', 'Este XML é de uma nota modelo 65. Só a NF-e, modelo 55, pode ser importada.');
    }

    public function test_xml_com_declaracao_de_entidade_e_recusado(): void
    {
        $malicioso = '<?xml version="1.0"?><!DOCTYPE nota [<!ENTITY x SYSTEM "file:///etc/passwd">]><nfeProc>&x;</nfeProc>';

        $this->lerNota($malicioso)
            ->assertStatus(422)
            ->assertJsonValidationErrors('arquivo');
    }

    public function test_nota_de_saida_da_propria_empresa_e_recusada(): void
    {
        $xml = $this->xml([
            'emitente' => ['CNPJ', '11222333000181', 'Polpa do Vale', 'Uniao', 'PI'],
            'destinatario' => ['CNPJ', '27561830000144', 'Mercadinho Sao Raimundo', 'Uniao', 'PI'],
        ]);

        $this->lerNota($xml)
            ->assertStatus(422)
            ->assertJsonPath('errors.arquivo.0', 'Esta é uma nota de saída emitida pela própria empresa. Venda se registra em Expedições.');
    }

    public function test_nota_de_entrada_da_propria_empresa_usa_o_produtor_como_fornecedor(): void
    {
        $xml = $this->xml([
            'tipo' => '0',
            'emitente' => ['CNPJ', '11222333000181', 'Polpa do Vale', 'Uniao', 'PI'],
            'destinatario' => ['CPF', '52998224725', 'Jose Ribamar da Silva', 'Barras', 'PI'],
        ]);

        $this->lerNota($xml)
            ->assertOk()
            ->assertJsonPath('data.nota.emitida_pela_empresa', true)
            ->assertJsonPath('data.fornecedor.nome', 'Jose Ribamar da Silva')
            ->assertJsonPath('data.fornecedor.documento', '529.982.247-25')
            ->assertJsonPath('data.fornecedor.cadastrado', null)
            ->assertJsonPath('data.avisos', []);
    }

    public function test_avisa_quando_a_nota_esta_em_nome_de_outra_empresa(): void
    {
        $xml = $this->xml(['destinatario' => ['CNPJ', '36648190000103', 'Supermercado Vila Nova', 'Campo Maior', 'PI']]);

        $this->lerNota($xml)
            ->assertOk()
            ->assertJsonCount(1, 'data.avisos');
    }

    public function test_importa_os_itens_com_a_nota_e_a_chave(): void
    {
        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/recebimentos/nfe', $this->importacao())
            ->assertCreated()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('mensagem', '2 recebimentos registrados a partir da nota.');

        $acerola = Recebimento::where('numero_lote', 'AC-202610-087')->firstOrFail();

        $this->assertSame('NF-e 4871', $acerola->documento_fiscal);
        $this->assertSame(self::CHAVE, $acerola->chave_nfe);
        $this->assertSame($this->cooperativa->id, $acerola->fornecedor_id);
        $this->assertSame($this->empresa->id, $acerola->empresa_id);
        $this->assertEquals(300, $acerola->quantidade_recebida);
        $this->assertSame($this->gerente->id, $acerola->user_id);

        $this->lerNota($this->xml())
            ->assertOk()
            ->assertJsonPath('data.ja_importada.recebimentos', 2);

        $this->actingAs($this->gerente, 'sanctum')
            ->getJson('/api/recebimentos?busca=NF-e 4871')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_cadastra_o_fornecedor_da_nota_quando_ainda_nao_existe(): void
    {
        $dados = $this->importacao([
            'fornecedor_id' => null,
            'fornecedor_novo' => ['nome' => 'Jose Ribamar da Silva', 'documento' => '52998224725'],
        ]);

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/recebimentos/nfe', $dados)
            ->assertCreated();

        $produtor = Fornecedor::where('nome', 'Jose Ribamar da Silva')->firstOrFail();

        $this->assertSame('529.982.247-25', $produtor->documento);
        $this->assertSame(2, Recebimento::where('fornecedor_id', $produtor->id)->count());
    }

    public function test_lote_ja_registrado_ou_repetido_na_nota_recusa_a_importacao_inteira(): void
    {
        Recebimento::factory()->for($this->empresa)->create([
            'materia_prima_id' => $this->manga->id,
            'numero_lote' => 'MA-202610-221',
        ]);

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/recebimentos/nfe', $this->importacao())
            ->assertStatus(422)
            ->assertJsonValidationErrors('itens.0.numero_lote');

        $repetido = $this->importacao();
        $repetido['itens'][1] = [...$repetido['itens'][0], 'numero_lote' => 'MA-NOVO'];
        $repetido['itens'][0]['numero_lote'] = 'MA-NOVO';

        $this->actingAs($this->gerente, 'sanctum')
            ->postJson('/api/recebimentos/nfe', $repetido)
            ->assertStatus(422)
            ->assertJsonValidationErrors('itens.1.numero_lote');

        $this->assertSame(1, Recebimento::count());
    }

    public function test_outra_empresa_nao_enxerga_o_fornecedor_nem_as_materias_primas(): void
    {
        $intruso = User::factory()->funcionario()->for(Empresa::factory())->create();

        $this->lerNota($this->xml(), $intruso)
            ->assertOk()
            ->assertJsonPath('data.fornecedor.cadastrado', null)
            ->assertJsonPath('data.itens.0.materia_prima_sugerida', null);

        $this->actingAs($intruso, 'sanctum')
            ->postJson('/api/recebimentos/nfe', $this->importacao())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fornecedor_id', 'itens.0.materia_prima_id']);
    }

    public function test_importacao_exige_login(): void
    {
        $this->postJson('/api/recebimentos/nfe/leitura')->assertUnauthorized();
        $this->postJson('/api/recebimentos/nfe', [])->assertUnauthorized();
    }

    /** @return array<string, mixed> */
    private function importacaoDoFuncionario(string $leitura): array
    {
        $dados = $this->importacao(['leitura' => $leitura]);

        foreach ($dados['itens'] as $posicao => $item) {
            unset($item['custo_unitario']);
            $dados['itens'][$posicao] = [...$item, 'indice' => $posicao];
        }

        return $dados;
    }

    public function test_funcionario_le_a_nota_sem_ver_valores(): void
    {
        $funcionario = User::factory()->funcionario()->for($this->empresa)->create();

        $resposta = $this->lerNota($this->xml(), $funcionario)->assertOk();

        $this->assertIsString($resposta->json('data.leitura'));
        $this->assertSame('MANGA TOMMY ATKINS IN NATURA', $resposta->json('data.itens.0.descricao'));
        $this->assertSame(850, (int) $resposta->json('data.itens.0.quantidade'));

        foreach ($resposta->json('data.itens') as $item) {
            $this->assertArrayNotHasKey('valor_unitario', $item);
            $this->assertArrayNotHasKey('valor_total', $item);
        }
    }

    public function test_funcionario_importa_e_o_custo_vem_da_nota_mesmo_que_ele_mande_outro(): void
    {
        $funcionario = User::factory()->funcionario()->for($this->empresa)->create();
        $leitura = $this->lerNota($this->xml(), $funcionario)->json('data.leitura');

        $dados = $this->importacaoDoFuncionario($leitura);
        $dados['itens'][0]['custo_unitario'] = 0.01;

        $resposta = $this->actingAs($funcionario, 'sanctum')
            ->postJson('/api/recebimentos/nfe', $dados)
            ->assertCreated();

        $this->assertArrayNotHasKey('custo_unitario', $resposta->json('data.0'));
        $this->assertEquals(2.9, (float) Recebimento::where('numero_lote', 'MA-202610-221')->value('custo_unitario'));
        $this->assertEquals(5.2, (float) Recebimento::where('numero_lote', 'AC-202610-087')->value('custo_unitario'));
    }

    public function test_leitura_de_outra_pessoa_nao_serve_para_o_funcionario(): void
    {
        $funcionario = User::factory()->funcionario()->for($this->empresa)->create();
        $leitura = $this->lerNota($this->xml(), $funcionario)->json('data.leitura');

        $this->actingAs(User::factory()->funcionario()->for($this->empresa)->create(), 'sanctum')
            ->postJson('/api/recebimentos/nfe', $this->importacaoDoFuncionario($leitura))
            ->assertStatus(422)
            ->assertJsonPath('errors.leitura.0', 'A leitura da nota expirou. Envie o arquivo XML de novo.');

        $this->assertSame(0, Recebimento::count());
    }
}
