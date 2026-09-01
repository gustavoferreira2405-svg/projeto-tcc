<?php

namespace Database\Seeders;

use App\Enums\PerfilUsuario;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\CodigoLoteService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Gera um historico produtivo realista de 8 meses.
 *
 * Trabalha em duas passagens porque a ordem importa: primeiro calcula quanto
 * cada lote vai consumir, depois cria os recebimentos com quantidade suficiente
 * para cobrir esse consumo, e so entao grava os lotes. Fazer o contrario
 * produziria saldo negativo — consumo maior do que a entrega registrada.
 *
 * Nenhum indicador e gravado: todos serao derivados destes dados.
 */
class LoteSeeder extends Seeder
{
    /** Perfil produtivo por produto: MP principal, rendimento tipico e ritmo mensal. */
    private const PERFIS = [
        'Polpa de Manga' => ['mp' => 'Manga Tommy in natura', 'rendimento' => 0.62, 'lotes_mes' => 4],
        'Polpa de Acerola' => ['mp' => 'Acerola in natura', 'rendimento' => 0.55, 'lotes_mes' => 3],
        'Polpa de Goiaba' => ['mp' => 'Goiaba in natura', 'rendimento' => 0.68, 'lotes_mes' => 3],
        'Polpa de Caju' => ['mp' => 'Caju in natura', 'rendimento' => 0.58, 'lotes_mes' => 2],
    ];

    private const MESES_DE_HISTORICO = 8;

    private const CIDADES = ['Barras/PI', 'Uniao/PI', 'Teresina/PI', 'Altos/PI'];

    /**
     * Insumos duraveis: a sobra atravessa os meses e vira estoque.
     *
     * O acido citrico fica proposital logo abaixo do minimo cadastrado, para
     * que a tela de alertas tenha um caso real na demonstracao.
     */
    private const FOLGA_DE_INSUMOS = [
        'Acido citrico' => 1.02,
        'Embalagem plastica 1kg' => 1.20,
    ];

    /**
     * Fruta in natura nao estoca: o que chega e processado no mes.
     *
     * Deixar sobra de fruta atravessando os meses produziria o absurdo de 400 kg
     * de manga de fevereiro ainda em estoque em setembro, vencida ha 200 dias.
     * Por isso a entrega do mes cobre exatamente o consumo do mes — exceto a do
     * mes corrente, que ainda esta na camara fria e por isso tem sobra.
     */
    private const FOLGA_DA_FRUTA_NO_MES_CORRENTE = 1.15;

    public function run(): void
    {
        mt_srand(20260828); // historico reproduzivel entre execucoes

        $registrantes = User::whereIn('role', [PerfilUsuario::Operador, PerfilUsuario::Gestor])->get();
        $produtos = Produto::all()->keyBy('nome');
        $materiasPrimas = MateriaPrima::all()->keyBy('nome');
        $fornecedoresFruta = Fornecedor::whereIn('nome', [
            'Sitio Boa Esperanca',
            'Fazenda Santa Rita',
            'Cooperativa dos Fruticultores do Vale',
        ])->get();
        $fornecedorInsumos = Fornecedor::where('nome', 'Distribuidora Insumos Norte')->firstOrFail();

        // 1a passagem: planeja os lotes sem gravar nada.
        $planejados = $this->planejarLotes($produtos, CarbonImmutable::today());

        // 2a passagem: cria os recebimentos que cobrem o consumo planejado.
        $recebimentos = $this->criarRecebimentos(
            $planejados,
            $materiasPrimas,
            $fornecedoresFruta,
            $fornecedorInsumos,
            $registrantes->first(),
        );

        // 3a passagem: grava os lotes consumindo dos recebimentos.
        foreach ($planejados as $plano) {
            $this->criarLote($plano, $recebimentos, $produtos, $registrantes->random());
        }
    }

    /**
     * Calcula quantidade produzida e consumo de cada lote, sem tocar no banco.
     *
     * @param  Collection<string, Produto>  $produtos
     * @return array<int, array<string, mixed>>
     */
    private function planejarLotes($produtos, CarbonImmutable $hoje): array
    {
        $planejados = [];

        for ($mesAtras = self::MESES_DE_HISTORICO - 1; $mesAtras >= 0; $mesAtras--) {
            $mes = $hoje->subMonths($mesAtras)->startOfMonth();

            foreach (self::PERFIS as $nomeProduto => $perfil) {
                for ($i = 0; $i < $perfil['lotes_mes']; $i++) {
                    $dataFabricacao = $mes->setDay(min($mes->daysInMonth, mt_rand(1, 28)));

                    if ($dataFabricacao->greaterThan($hoje)) {
                        continue;
                    }

                    $quantidadeFruta = round(mt_rand(2000, 9000) / 10, 4);
                    $rendimento = $perfil['rendimento'] + (mt_rand(-50, 50) / 1000);
                    $quantidadeProduzida = round($quantidadeFruta * $rendimento, 4);

                    $planejados[] = [
                        'produto' => $nomeProduto,
                        'unidade_medida' => $produtos[$nomeProduto]->unidade_medida,
                        'data_fabricacao' => $dataFabricacao,
                        'competencia' => $mes->format('Ym'),
                        'quantidade_produzida' => $quantidadeProduzida,
                        'consumos' => [
                            $perfil['mp'] => $quantidadeFruta,
                            'Acido citrico' => round($quantidadeProduzida * 0.001, 4),
                            'Embalagem plastica 1kg' => (float) ceil($quantidadeProduzida),
                        ],
                    ];
                }
            }
        }

        return $planejados;
    }

    /**
     * Cria um recebimento por (materia-prima, mes), com quantidade suficiente
     * para o consumo planejado mais uma folga que vira saldo em estoque.
     *
     * @param  array<int, array<string, mixed>>  $planejados
     * @return array<string, Recebimento> chaveado por "materia-prima|competencia"
     */
    private function criarRecebimentos(
        array $planejados,
        $materiasPrimas,
        $fornecedoresFruta,
        Fornecedor $fornecedorInsumos,
        User $registrante,
    ): array {
        $consumoPorLote = [];

        foreach ($planejados as $plano) {
            foreach ($plano['consumos'] as $nomeMp => $quantidade) {
                $chave = $nomeMp.'|'.$plano['competencia'];
                $consumoPorLote[$chave] ??= ['nome' => $nomeMp, 'competencia' => $plano['competencia'], 'total' => 0];
                $consumoPorLote[$chave]['total'] += $quantidade;
            }
        }

        $recebimentos = [];

        foreach ($consumoPorLote as $chave => $consumo) {
            $materiaPrima = $materiasPrimas[$consumo['nome']];
            $ehInsumo = in_array($consumo['nome'], ['Acido citrico', 'Embalagem plastica 1kg'], true);
            $fornecedor = $ehInsumo ? $fornecedorInsumos : $fornecedoresFruta->random();

            $mes = CarbonImmutable::createFromFormat('Ym', $consumo['competencia'])->startOfMonth();
            $folga = $this->folgaDeEstoque($consumo['nome'], $mes);

            $recebimentos[$chave] = Recebimento::create([
                'materia_prima_id' => $materiaPrima->id,
                'numero_lote' => $this->numeroDoLote($consumo['nome'], $mes),
                'fornecedor_id' => $fornecedor->id,
                'procedencia' => $ehInsumo
                    ? 'Distribuidora Insumos Norte - Teresina/PI'
                    : $fornecedor->nome.' - '.self::CIDADES[array_rand(self::CIDADES)],
                'quantidade_recebida' => round($consumo['total'] * $folga, 4),
                'custo_unitario' => $ehInsumo
                    ? (float) $materiaPrima->custo_unitario_referencia
                    // Fruta: o preco pago varia +/- 15% com a sazonalidade.
                    : round((float) $materiaPrima->custo_unitario_referencia * (mt_rand(85, 115) / 100), 4),
                'data_recebimento' => $mes->setDay(1),
                'data_validade' => $this->validadeDoInsumo($consumo['nome'], $mes),
                'user_id' => $registrante->id,
            ]);
        }

        return $recebimentos;
    }

    /**
     * @param  array<string, mixed>  $plano
     * @param  array<string, Recebimento>  $recebimentos
     * @param  Collection<string, Produto>  $produtos
     */
    private function criarLote(array $plano, array $recebimentos, $produtos, User $registrante): void
    {
        DB::transaction(function () use ($plano, $recebimentos, $produtos, $registrante) {
            $produto = $produtos[$plano['produto']];
            $dataFabricacao = $plano['data_fabricacao'];

            $lote = Lote::create([
                'codigo_lote' => (new CodigoLoteService)->gerar($produto, $dataFabricacao),
                'produto_id' => $produto->id,
                'quantidade_produzida' => $plano['quantidade_produzida'],
                'unidade_medida' => $produto->unidade_medida,
                'data_fabricacao' => $dataFabricacao,
                'data_validade' => $dataFabricacao->addMonths(12),
                'observacoes' => mt_rand(1, 5) === 1 ? 'Fruta recebida com maturacao acima do padrao.' : null,
                'user_id' => $registrante->id,
                'created_at' => $dataFabricacao->setTime(mt_rand(7, 16), mt_rand(0, 59)),
                'updated_at' => $dataFabricacao->setTime(mt_rand(7, 16), mt_rand(0, 59)),
            ]);

            $primeira = true;

            foreach ($plano['consumos'] as $nomeMp => $quantidade) {
                $recebimento = $recebimentos[$nomeMp.'|'.$plano['competencia']];
                $custoUnitario = (float) $recebimento->custo_unitario;

                $lote->materiasPrimas()->create([
                    'recebimento_id' => $recebimento->id,
                    'materia_prima_id' => $recebimento->materia_prima_id,
                    // A fruta vem primeiro no plano e e a base do rendimento.
                    'principal' => $primeira,
                    'quantidade_utilizada' => $quantidade,
                    'custo_unitario' => $custoUnitario,
                    // Derivado, nunca digitado — mesma regra do LoteService.
                    'custo_total' => round($quantidade * $custoUnitario, 2),
                ]);

                $primeira = false;
            }

            $produzido = $plano['quantidade_produzida'];

            $lote->custos()->createMany([
                [
                    'tipo' => 'mao_de_obra',
                    'descricao' => 'Equipe de processamento e envase',
                    'valor' => round($produzido * (mt_rand(30, 42) / 100), 2),
                ],
                [
                    'tipo' => 'indireto',
                    'descricao' => 'Energia eletrica e camara fria',
                    'valor' => round($produzido * (mt_rand(8, 16) / 100), 2),
                ],
                [
                    'tipo' => 'indireto',
                    'descricao' => 'Agua tratada e higienizacao',
                    'valor' => round($produzido * (mt_rand(3, 7) / 100), 2),
                ],
            ]);

            if (mt_rand(1, 4) === 1) {
                $lote->custos()->create([
                    'tipo' => 'outro',
                    'descricao' => 'Frete da materia-prima ate a unidade',
                    'valor' => round(mt_rand(8000, 25000) / 100, 2),
                ]);
            }
        });
    }

    /**
     * Quanto a entrega excede o consumo do mes.
     *
     * Insumos duraveis acumulam sobra; fruta so sobra no mes corrente, porque
     * a dos meses anteriores ja foi processada ou descartada.
     */
    private function folgaDeEstoque(string $nomeMateriaPrima, CarbonImmutable $mes): float
    {
        if (isset(self::FOLGA_DE_INSUMOS[$nomeMateriaPrima])) {
            return self::FOLGA_DE_INSUMOS[$nomeMateriaPrima];
        }

        return $mes->isSameMonth(CarbonImmutable::today())
            ? self::FOLGA_DA_FRUTA_NO_MES_CORRENTE
            : 1.0;
    }

    private function numeroDoLote(string $nomeMateriaPrima, CarbonImmutable $mes): string
    {
        $sigla = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nomeMateriaPrima) ?: 'MP', 0, 2));

        return $sigla.'-'.$mes->format('Ym').'-'.str_pad((string) mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Fruta in natura nao recebe validade longa; os insumos recebem. O lote de
     * embalagem do mes corrente vence em 20 dias, para que o alerta de validade
     * tenha um caso real na demonstracao.
     */
    private function validadeDoInsumo(string $nomeMateriaPrima, CarbonImmutable $mes): ?string
    {
        if ($nomeMateriaPrima === 'Acido citrico') {
            return $mes->addMonths(18)->toDateString();
        }

        if ($nomeMateriaPrima === 'Embalagem plastica 1kg') {
            return $mes->isSameMonth(CarbonImmutable::today())
                ? CarbonImmutable::today()->addDays(20)->toDateString()
                : $mes->addMonths(24)->toDateString();
        }

        return $mes->addDays(mt_rand(10, 25))->toDateString();
    }
}
