<?php

namespace Database\Seeders;

use App\Enums\PerfilUsuario;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\User;
use App\Services\CodigoLoteService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Gera um historico produtivo realista de 8 meses.
 *
 * Cada lote e criado como o sistema o criaria: um unico registro com suas
 * materias-primas e custos. Nenhum indicador e gravado — todos serao
 * derivados destes dados.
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

        $acidoCitrico = $materiasPrimas['Acido citrico'];
        $embalagem = $materiasPrimas['Embalagem plastica 1kg'];
        $codigos = new CodigoLoteService;

        $hoje = CarbonImmutable::today();

        for ($mesAtras = self::MESES_DE_HISTORICO - 1; $mesAtras >= 0; $mesAtras--) {
            $mes = $hoje->subMonths($mesAtras)->startOfMonth();

            foreach (self::PERFIS as $nomeProduto => $perfil) {
                $produto = $produtos[$nomeProduto];
                $materiaPrima = $materiasPrimas[$perfil['mp']];

                for ($i = 0; $i < $perfil['lotes_mes']; $i++) {
                    $dataFabricacao = $mes->setDay(min($mes->daysInMonth, mt_rand(1, 28)));

                    if ($dataFabricacao->greaterThan($hoje)) {
                        continue;
                    }

                    $this->criarLote(
                        $codigos,
                        $produto,
                        $materiaPrima,
                        $acidoCitrico,
                        $embalagem,
                        $fornecedoresFruta->random(),
                        $fornecedorInsumos,
                        $registrantes->random(),
                        $dataFabricacao,
                        $perfil['rendimento'],
                    );
                }
            }
        }
    }

    private function criarLote(
        CodigoLoteService $codigos,
        Produto $produto,
        MateriaPrima $materiaPrima,
        MateriaPrima $acidoCitrico,
        MateriaPrima $embalagem,
        Fornecedor $fornecedorFruta,
        Fornecedor $fornecedorInsumos,
        User $registrante,
        CarbonImmutable $dataFabricacao,
        float $rendimentoBase,
    ): void {
        DB::transaction(function () use (
            $codigos,
            $produto,
            $materiaPrima,
            $acidoCitrico,
            $embalagem,
            $fornecedorFruta,
            $fornecedorInsumos,
            $registrante,
            $dataFabricacao,
            $rendimentoBase
        ) {
            // Fruta recebida e rendimento real do dia (variacao de +/- 5 p.p.)
            $quantidadeFruta = round(mt_rand(2000, 9000) / 10, 4);
            $rendimento = $rendimentoBase + (mt_rand(-50, 50) / 1000);
            $quantidadeProduzida = round($quantidadeFruta * $rendimento, 4);

            // Preco pago varia +/- 15% em torno da referencia (sazonalidade)
            $precoFruta = round((float) $materiaPrima->custo_unitario_referencia * (mt_rand(85, 115) / 100), 4);

            $lote = Lote::create([
                'codigo_lote' => $codigos->gerar($produto, $dataFabricacao),
                'produto_id' => $produto->id,
                'quantidade_produzida' => $quantidadeProduzida,
                'unidade_medida' => $produto->unidade_medida,
                'data_fabricacao' => $dataFabricacao,
                'data_validade' => $dataFabricacao->addMonths(12),
                'observacoes' => mt_rand(1, 5) === 1 ? 'Fruta recebida com maturacao acima do padrao.' : null,
                'user_id' => $registrante->id,
                'created_at' => $dataFabricacao->setTime(mt_rand(7, 16), mt_rand(0, 59)),
                'updated_at' => $dataFabricacao->setTime(mt_rand(7, 16), mt_rand(0, 59)),
            ]);

            // MP principal: base do rendimento e do desperdicio
            $this->adicionarMateriaPrima($lote, $materiaPrima, $fornecedorFruta, [
                'lote_mp' => $this->numeroLoteMp($materiaPrima, $dataFabricacao),
                'procedencia' => $fornecedorFruta->nome.' - '.self::CIDADES[array_rand(self::CIDADES)],
                'principal' => true,
                'quantidade_utilizada' => $quantidadeFruta,
                'custo_unitario' => $precoFruta,
            ]);

            // Insumos secundarios: entram no custo, nao no rendimento
            $this->adicionarMateriaPrima($lote, $acidoCitrico, $fornecedorInsumos, [
                'lote_mp' => 'AC-'.$dataFabricacao->format('Ym').'-'.str_pad((string) mt_rand(1, 99), 2, '0', STR_PAD_LEFT),
                'procedencia' => 'Distribuidora Insumos Norte - Teresina/PI',
                'principal' => false,
                'quantidade_utilizada' => round($quantidadeProduzida * 0.001, 4),
                'custo_unitario' => (float) $acidoCitrico->custo_unitario_referencia,
            ]);

            $this->adicionarMateriaPrima($lote, $embalagem, $fornecedorInsumos, [
                'lote_mp' => 'EMB-'.$dataFabricacao->format('Ym'),
                'procedencia' => 'Distribuidora Insumos Norte - Teresina/PI',
                'principal' => false,
                'quantidade_utilizada' => ceil($quantidadeProduzida),
                'custo_unitario' => (float) $embalagem->custo_unitario_referencia,
            ]);

            $lote->custos()->createMany([
                [
                    'tipo' => 'mao_de_obra',
                    'descricao' => 'Equipe de processamento e envase',
                    'valor' => round($quantidadeProduzida * (mt_rand(30, 42) / 100), 2),
                ],
                [
                    'tipo' => 'indireto',
                    'descricao' => 'Energia eletrica e camara fria',
                    'valor' => round($quantidadeProduzida * (mt_rand(8, 16) / 100), 2),
                ],
                [
                    'tipo' => 'indireto',
                    'descricao' => 'Agua tratada e higienizacao',
                    'valor' => round($quantidadeProduzida * (mt_rand(3, 7) / 100), 2),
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

    /** @param  array<string, mixed>  $dados */
    private function adicionarMateriaPrima(Lote $lote, MateriaPrima $materiaPrima, Fornecedor $fornecedor, array $dados): void
    {
        $lote->materiasPrimas()->create([
            ...$dados,
            'materia_prima_id' => $materiaPrima->id,
            'fornecedor_id' => $fornecedor->id,
            // Derivado, nunca digitado — mesma regra aplicada pelo LoteService.
            'custo_total' => round($dados['quantidade_utilizada'] * $dados['custo_unitario'], 2),
        ]);
    }

    private function numeroLoteMp(MateriaPrima $materiaPrima, CarbonImmutable $data): string
    {
        $sigla = strtoupper(substr($materiaPrima->nome, 0, 2));
        $sequencial = str_pad((string) mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

        return $sigla.'-'.$data->format('Y').'-'.$sequencial;
    }
}
