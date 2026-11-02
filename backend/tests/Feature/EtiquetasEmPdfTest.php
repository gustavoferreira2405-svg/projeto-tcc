<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\EtiquetaService;
use App\Support\ConteudoDaEtiqueta;
use chillerlan\QRCode\QRCode;
use Dompdf\Dompdf;
use Dompdf\Frame;
use Dompdf\Options;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EtiquetasEmPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $funcionario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->funcionario = User::factory()->funcionario()->create();
    }

    /** @param  array<string, mixed>  $corpo */
    private function imprimir(string $tipo, array $corpo, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->funcionario, 'sanctum')->postJson("/api/etiquetas/{$tipo}", $corpo);
    }

    /** @param  array<string, mixed>  $atributos */
    private function recebimento(array $atributos = []): Recebimento
    {
        return Recebimento::factory()->create([
            'materia_prima_id' => MateriaPrima::factory()->create(['nome' => 'Manga Tommy Atkins'])->id,
            'fornecedor_id' => Fornecedor::factory()->create(['nome' => 'Cooperativa do Vale'])->id,
            'numero_lote' => 'MA-202609-001',
            'data_recebimento' => '2026-09-12',
            'data_validade' => '2026-12-31',
            ...$atributos,
        ]);
    }

    /** @param  array<string, mixed>  $atributos */
    private function lote(array $atributos = []): Lote
    {
        return Lote::factory()->create([
            'produto_id' => Produto::factory()->create(['nome' => 'Polpa de Acerola'])->id,
            'codigo_lote' => 'PAC-20260617-001',
            'data_fabricacao' => '2026-06-17',
            'data_validade' => '2026-12-17',
            ...$atributos,
        ]);
    }

    private function paginas(string $pdf): int
    {
        return preg_match_all('#/Type\s*/Page[^s]#', $pdf);
    }

    private function imagens(string $pdf): int
    {
        return preg_match_all('#/Subtype\s*/Image#', $pdf);
    }

    /** @param  list<array{etiqueta: mixed, copias: int}>  $itens */
    private function textoDaPagina(array $itens): string
    {
        $servico = app(EtiquetaService::class);
        $corpo = Str::after($servico->html($servico->distribuir($itens)), '<body>');

        return trim((string) preg_replace('/\s+/u', ' ', strip_tags(str_replace('<br>', ' ', $corpo))));
    }

    private function fimDoTexto(EtiquetaService $servico, array $etiqueta): float
    {
        $fim = 0.0;
        $opcoes = new Options;
        $opcoes->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($opcoes);
        $dompdf->setCallbacks([['event' => 'end_frame', 'f' => function (Frame $frame) use (&$fim) {
            $no = $frame->get_node();

            if ($no instanceof \DOMElement && $no->getAttribute('class') === 'dados') {
                $fim = max($fim, ($frame->get_position('y') + $frame->get_margin_height()) * 25.4 / 72);
            }
        }]]);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($servico->html($servico->distribuir([['etiqueta' => $etiqueta, 'copias' => 1]])), 'UTF-8');
        $dompdf->render();

        return $fim;
    }

    public function test_folha_informa_o_modelo_para_a_tela_desenhar(): void
    {
        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/etiquetas/folha')
            ->assertOk()
            ->assertExactJson(['data' => [
                'colunas' => 3,
                'linhas' => 7,
                'etiquetas_por_folha' => 21,
                'etiquetas_maximas' => 420,
                'etiqueta' => ['largura_mm' => 63.5, 'altura_mm' => 38.1],
            ]]);
    }

    public function test_distribui_as_copias_juntas_na_ordem_pedida_comecando_no_meio_da_folha(): void
    {
        $folhas = app(EtiquetaService::class)->distribuir([
            ['etiqueta' => 'A', 'copias' => 3],
            ['etiqueta' => 'B', 'copias' => 20],
            ['etiqueta' => 'C', 'copias' => 1],
        ], 20);

        $this->assertCount(3, $folhas);
        $this->assertSame([[20, 'A'], [21, 'A']], array_map(fn (array $lugar) => [$lugar['posicao'], $lugar['etiqueta']], $folhas[0]));
        $this->assertSame(range(1, 21), array_column($folhas[1], 'posicao'));
        $this->assertSame(['A', ...array_fill(0, 20, 'B')], array_column($folhas[1], 'etiqueta'));
        $this->assertSame([[1, 'C']], array_map(fn (array $lugar) => [$lugar['posicao'], $lugar['etiqueta']], $folhas[2]));
    }

    public function test_posicoes_em_milimetros_seguem_o_modelo_e_o_ajuste_fino(): void
    {
        $servico = app(EtiquetaService::class);
        $posicao = fn (int $numero) => collect($servico->grade())->firstWhere('posicao', $numero);

        $this->assertSame(['posicao' => 1, 'linha' => 1, 'coluna' => 1, 'x_mm' => 7.2, 'y_mm' => 15.15], $posicao(1));
        $this->assertSame(['posicao' => 5, 'linha' => 2, 'coluna' => 2, 'x_mm' => 73.2, 'y_mm' => 53.25], $posicao(5));
        $this->assertSame(['posicao' => 21, 'linha' => 7, 'coluna' => 3, 'x_mm' => 139.2, 'y_mm' => 243.75], $posicao(21));

        config(['etiquetas.ajuste_x_mm' => 1.5, 'etiquetas.ajuste_y_mm' => -0.5]);

        $this->assertSame(['posicao' => 1, 'linha' => 1, 'coluna' => 1, 'x_mm' => 8.7, 'y_mm' => 14.65], $posicao(1));
    }

    public function test_ajuste_fino_vem_do_env_e_aceita_virgula(): void
    {
        putenv('ETIQUETAS_AJUSTE_X_MM=1,5');
        putenv('ETIQUETAS_AJUSTE_Y_MM=-0.8');

        try {
            $configuracao = require config_path('etiquetas.php');
        } finally {
            putenv('ETIQUETAS_AJUSTE_X_MM');
            putenv('ETIQUETAS_AJUSTE_Y_MM');
        }

        $this->assertSame(1.5, $configuracao['ajuste_x_mm']);
        $this->assertSame(-0.8, $configuracao['ajuste_y_mm']);
        $this->assertFalse($configuracao['contorno']);
    }

    public function test_texto_da_etiqueta_do_recebimento_sem_custo_nem_quantidade(): void
    {
        $completo = $this->recebimento(['quantidade_recebida' => 437.5, 'custo_unitario' => 12.34]);
        $vazio = $this->recebimento([
            'numero_lote' => 'MA-202609-002',
            'fornecedor_id' => null,
            'data_recebimento' => null,
            'data_validade' => null,
            'quantidade_recebida' => 437.5,
        ]);
        $servico = app(EtiquetaService::class);

        $texto = $this->textoDaPagina([
            ['etiqueta' => $servico->doRecebimento($completo), 'copias' => 1],
            ['etiqueta' => $servico->doRecebimento($vazio), 'copias' => 1],
        ]);

        foreach ([
            'ENT-20260912-001 Recebimento Manga Tommy Atkins Fornecedor Cooperativa do Vale Lote do fornecedor MA-202609-001 Recebido: 12/09/2026 Validade: 31/12/2026',
            'Fornecedor não informado Lote do fornecedor MA-202609-002 Recebido: sem data Sem validade',
        ] as $trecho) {
            $this->assertStringContainsString($trecho, $texto);
        }

        foreach (['R$', '437', '12,34', '12.34'] as $proibido) {
            $this->assertStringNotContainsString($proibido, $texto);
        }
    }

    public function test_texto_da_etiqueta_do_lote_sem_quantidade(): void
    {
        $comValidade = $this->lote(['quantidade_produzida' => 437.5]);
        $semValidade = $this->lote(['codigo_lote' => 'PAC-20260617-002', 'data_validade' => null]);
        $servico = app(EtiquetaService::class);

        $texto = $this->textoDaPagina([
            ['etiqueta' => $servico->doLote($comValidade), 'copias' => 1],
            ['etiqueta' => $servico->doLote($semValidade), 'copias' => 1],
        ]);

        $this->assertStringContainsString('PAC-20260617-001 Lote de produção Polpa de Acerola Fabricação: 17/06/2026 Validade: 17/12/2026', $texto);
        $this->assertStringContainsString('PAC-20260617-002 Lote de produção Polpa de Acerola Fabricação: 17/06/2026 Sem validade', $texto);
        $this->assertStringNotContainsString('437', $texto);
    }

    public function test_textos_longos_sao_cortados_no_servidor(): void
    {
        $recebimento = $this->recebimento([
            'materia_prima_id' => MateriaPrima::factory()->create(['nome' => 'POLPA DE ACEROLA CONGELADA PARA INDÚSTRIA DE SORVETES'])->id,
            'fornecedor_id' => Fornecedor::factory()->create(['nome' => 'COOPERATIVA AGROPECUÁRIA DO VALE DO SÃO FRANCISCO LTDA'])->id,
            'numero_lote' => 'LOTE-2026-09-ACEROLA-000123-XYZ',
        ]);

        $etiqueta = app(EtiquetaService::class)->doRecebimento($recebimento);

        $this->assertCount(2, $etiqueta['nome']);
        $this->assertStringEndsWith('…', $etiqueta['nome'][1]);
        $this->assertCount(2, $etiqueta['campos'][0]['linhas']);
        $this->assertStringEndsWith('…', $etiqueta['campos'][0]['linhas'][1]);
        $this->assertCount(1, $etiqueta['campos'][1]['linhas']);
        $this->assertStringEndsWith('…', $etiqueta['campos'][1]['linhas'][0]);
    }

    public function test_o_texto_mais_longo_cabe_na_altura_da_etiqueta(): void
    {
        $longo = 'MARACUJÁ AZEDO SELECIONADO DA COOPERATIVA AGROPECUÁRIA DO VALE DO SÃO FRANCISCO';
        $atributos = [
            'materia_prima_id' => MateriaPrima::factory()->create(['nome' => $longo])->id,
            'fornecedor_id' => Fornecedor::factory()->create(['nome' => $longo])->id,
            'numero_lote' => 'LOTE-2026-09-MARACUJA-000123-XYZ-ABCDEFGHIJ',
        ];
        $servico = app(EtiquetaService::class);
        $etiquetas = [
            'recebimento com data' => $servico->doRecebimento($this->recebimento($atributos)),
            'recebimento sem data' => $servico->doRecebimento($this->recebimento([
                ...$atributos,
                'numero_lote' => $atributos['numero_lote'].'-2',
                'data_recebimento' => null,
            ])),
            'lote' => $servico->doLote($this->lote(['produto_id' => Produto::factory()->create(['nome' => $longo])->id])),
        ];
        $folha = config('etiquetas.folha');
        $fimDaEtiqueta = $servico->grade()[0]['y_mm'] + $folha['etiqueta_altura_mm'];

        foreach ($etiquetas as $caso => $etiqueta) {
            $this->assertLessThanOrEqual($fimDaEtiqueta - 1, $this->fimDoTexto($servico, $etiqueta), $caso);
        }
    }

    public function test_qr_code_de_ida_e_volta(): void
    {
        $servico = app(EtiquetaService::class);
        $recebimento = $this->recebimento();
        $lote = $this->lote();

        foreach ([
            [$servico->doRecebimento($recebimento), ConteudoDaEtiqueta::montar($recebimento->empresa_id, 'ENT-20260912-001')],
            [$servico->doLote($lote), ConteudoDaEtiqueta::montar($lote->empresa_id, 'PAC-20260617-001')],
        ] as [$etiqueta, $esperado]) {
            $this->assertStringStartsWith('data:image/png;base64,', $etiqueta['qr']);

            $lido = (new QRCode)->readFromBlob(base64_decode(Str::after($etiqueta['qr'], 'base64,')));

            $this->assertSame($esperado, $lido->data);
            $this->assertSame('Q', (string) $lido->eccLevel);
            $this->assertSame(2, $lido->version->getVersionNumber());
        }
    }

    public function test_pdf_baixado_com_cabecalhos_e_um_qr_code_por_registro(): void
    {
        $primeiro = $this->recebimento();
        $segundo = $this->recebimento(['numero_lote' => 'MA-202609-002']);

        $resposta = $this->imprimir('recebimentos', [
            'itens' => [['id' => $primeiro->id, 'copias' => 3], ['id' => $segundo->id, 'copias' => 2]],
            'inicio' => 1,
        ])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="etiquetas-de-2-recebimentos.pdf"');

        $this->assertStringContainsString('no-store', $resposta->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $resposta->headers->get('Cache-Control'));

        $pdf = $resposta->getContent();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(1, $this->paginas($pdf));
        $this->assertSame(2, $this->imagens($pdf));

        $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro->id, 'copias' => 1]]])
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="etiquetas-ENT-20260912-001.pdf"');

        $this->imprimir('lotes', ['itens' => [['id' => $this->lote()->id, 'copias' => 2]], 'inicio' => 7])
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="etiquetas-PAC-20260617-001.pdf"');
    }

    public function test_comeca_na_etiqueta_escolhida_e_nao_deixa_pagina_em_branco(): void
    {
        $id = $this->recebimento()->id;

        foreach ([[21, 1, 1], [25, 5, 2], [1, 21, 1], [2, 21, 2]] as [$copias, $inicio, $paginas]) {
            $pdf = $this->imprimir('recebimentos', ['itens' => [['id' => $id, 'copias' => $copias]], 'inicio' => $inicio])
                ->assertOk()
                ->getContent();

            $this->assertSame($paginas, $this->paginas($pdf), "{$copias} cópias a partir da etiqueta {$inicio}");
        }
    }

    public function test_imprime_o_limite_de_420_etiquetas(): void
    {
        $pdf = $this->imprimir('lotes', ['itens' => [['id' => $this->lote()->id, 'copias' => 420]]])
            ->assertOk()
            ->getContent();

        $this->assertSame(20, $this->paginas($pdf));
        $this->assertSame(1, $this->imagens($pdf));
    }

    public function test_pdf_sobe_memoria_e_tempo_so_quando_estao_abaixo_do_necessario(): void
    {
        $memoria = ini_get('memory_limit');
        $tempo = (int) ini_get('max_execution_time');
        $servico = app(EtiquetaService::class);
        $folhas = $servico->distribuir([['etiqueta' => $servico->doLote($this->lote()), 'copias' => 1]]);

        try {
            ini_set('memory_limit', (string) max(128 * 1024 * 1024, memory_get_usage(true) + 32 * 1024 * 1024));
            set_time_limit(30);

            $servico->pdf($folhas, 'Teste');

            $this->assertSame(256 * 1024 * 1024, ini_parse_quantity(ini_get('memory_limit')));
            $this->assertSame('120', ini_get('max_execution_time'));

            ini_set('memory_limit', '-1');
            set_time_limit(0);

            $servico->pdf($folhas, 'Teste');

            $this->assertSame('-1', ini_get('memory_limit'));
            $this->assertSame('0', ini_get('max_execution_time'));
        } finally {
            ini_set('memory_limit', $memoria);
            set_time_limit($tempo);
        }
    }

    public function test_contorno_para_calibrar_so_aparece_quando_ligado(): void
    {
        $servico = app(EtiquetaService::class);
        $folhas = $servico->distribuir([['etiqueta' => $servico->doLote($this->lote()), 'copias' => 1]]);

        $this->assertStringNotContainsString('class="contorno"', $servico->html($folhas));

        config(['etiquetas.contorno' => true]);

        $this->assertSame(21, substr_count($servico->html($folhas), 'class="contorno"'));
    }

    public function test_registro_de_outra_empresa_ou_excluido_e_recusado(): void
    {
        $outra = Empresa::factory()->create();
        $recebimentoDaOutra = Recebimento::factory()->for($outra)->create();
        $loteDaOutra = Lote::factory()->for($outra)->create();
        $loteExcluido = $this->lote();
        $loteExcluido->delete();

        $this->imprimir('recebimentos', ['itens' => [['id' => $recebimentoDaOutra->id, 'copias' => 1]]])
            ->assertUnprocessable()
            ->assertJsonPath('errors', ['itens.0.id' => ['Recebimento não encontrado nesta empresa.']]);

        foreach ([$loteDaOutra, $loteExcluido] as $lote) {
            $this->imprimir('lotes', ['itens' => [['id' => $lote->id, 'copias' => 1]]])
                ->assertUnprocessable()
                ->assertJsonPath('errors', ['itens.0.id' => ['Lote não encontrado nesta empresa.']]);
        }
    }

    public function test_limites_de_copias_itens_e_primeira_etiqueta(): void
    {
        $primeiro = $this->recebimento()->id;
        $segundo = $this->recebimento(['numero_lote' => 'MA-202609-002'])->id;

        $this->imprimir('recebimentos', ['itens' => []])
            ->assertJsonPath('errors.itens.0', 'Escolha pelo menos um recebimento para imprimir.');
        $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro, 'copias' => 0]]])
            ->assertJsonPath('errors', ['itens.0.copias' => ['Informe pelo menos uma cópia.']]);
        $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro, 'copias' => 1.5]]])
            ->assertJsonPath('errors', ['itens.0.copias' => ['Informe o número de cópias, sem vírgula.']]);
        $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro, 'copias' => 421]]])
            ->assertJsonPath('errors', ['itens.0.copias' => ['Cada impressão pode ter até 420 etiquetas. Diminua as cópias ou imprima em duas vezes.']]);
        $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro, 'copias' => 210], ['id' => $segundo, 'copias' => 211]]])
            ->assertJsonPath('errors', ['itens' => ['Cada impressão pode ter até 420 etiquetas. Você pediu 421. Diminua as cópias ou imprima em duas vezes.']]);
        $this->assertSame(
            ['Este recebimento aparece duas vezes. Junte as cópias numa linha só.'],
            $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro, 'copias' => 1], ['id' => $primeiro, 'copias' => 2]]])
                ->json('errors')['itens.1.id'],
        );
        $this->imprimir('recebimentos', ['itens' => array_map(fn (int $id) => ['id' => $id, 'copias' => 1], range(1, 421))])
            ->assertJsonPath('errors.itens.0', 'Cada impressão pode ter até 420 etiquetas. Diminua as cópias ou imprima em duas vezes.');

        foreach ([0, 22, 'quinta'] as $inicio) {
            $this->imprimir('recebimentos', ['itens' => [['id' => $primeiro, 'copias' => 1]], 'inicio' => $inicio])
                ->assertJsonPath('errors', ['inicio' => ['Escolha uma etiqueta de 1 a 21 da folha.']]);
        }
    }

    public function test_os_tres_niveis_imprimem(): void
    {
        $recebimento = $this->recebimento()->id;
        $lote = $this->lote()->id;

        foreach ([$this->funcionario, User::factory()->gerente()->create(), User::factory()->administrador()->create()] as $usuario) {
            $this->actingAs($usuario, 'sanctum')->getJson('/api/etiquetas/folha')->assertOk();
            $this->imprimir('recebimentos', ['itens' => [['id' => $recebimento, 'copias' => 1]]], $usuario)->assertOk();
            $this->imprimir('lotes', ['itens' => [['id' => $lote, 'copias' => 1]]], $usuario)->assertOk();
        }
    }

    public function test_obedece_a_matriz_de_permissoes(): void
    {
        $recebimento = ['itens' => [['id' => $this->recebimento()->id, 'copias' => 1]]];
        $lote = ['itens' => [['id' => $this->lote()->id, 'copias' => 1]]];

        config(['permissoes.etiquetas.imprimir' => []]);
        $this->actingAs($this->funcionario, 'sanctum')->getJson('/api/etiquetas/folha')->assertForbidden();
        $this->imprimir('recebimentos', $recebimento)->assertForbidden();
        $this->imprimir('lotes', $lote)->assertForbidden();

        config(['permissoes' => require config_path('permissoes.php')]);
        config(['permissoes.entradas.consultar' => []]);
        $this->imprimir('recebimentos', $recebimento)->assertForbidden();
        $this->imprimir('lotes', $lote)->assertOk();

        config(['permissoes' => require config_path('permissoes.php')]);
        config(['permissoes.lotes.consultar' => []]);
        $this->imprimir('lotes', $lote)->assertForbidden();
        $this->imprimir('recebimentos', $recebimento)->assertOk();
    }

    public function test_sem_login_responde_401(): void
    {
        $this->getJson('/api/etiquetas/folha')->assertUnauthorized();
        $this->postJson('/api/etiquetas/recebimentos', [])->assertUnauthorized();
        $this->postJson('/api/etiquetas/lotes', [])->assertUnauthorized();
    }

    public function test_leitura_e_impressao_tem_limites_por_minuto_separados(): void
    {
        foreach (['GET' => 'api/etiquetas/folha', 'POST' => 'api/etiquetas/recebimentos'] as $metodo => $caminho) {
            $rota = Route::getRoutes()->match(Request::create("/{$caminho}", $metodo));
            $this->assertContains('throttle:20,1,etiquetas-impressao', $rota->gatherMiddleware());
        }

        $recebimento = $this->recebimento();

        foreach (range(1, 25) as $leitura) {
            $this->actingAs($this->funcionario, 'sanctum')
                ->getJson('/api/etiquetas/leitura?uso=rastreabilidade&conteudo='.$recebimento->codigo)
                ->assertOk();
        }

        $this->imprimir('recebimentos', ['itens' => [['id' => $recebimento->id, 'copias' => 1]]])->assertOk();
    }
}
