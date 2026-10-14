<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Services\CodigoLoteService;
use App\Support\EmpresaAtual;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HistoricoSeeder extends Seeder
{
    private const PERFIS = [
        'Polpa de Manga' => ['mp' => 'Manga Tommy in natura', 'rendimento' => 0.62, 'lotes_mes' => 2],
        'Polpa de Acerola' => ['mp' => 'Acerola in natura', 'rendimento' => 0.55, 'lotes_mes' => 2],
        'Polpa de Goiaba' => ['mp' => 'Goiaba in natura', 'rendimento' => 0.68, 'lotes_mes' => 2],
        'Polpa de Caju' => ['mp' => 'Caju in natura', 'rendimento' => 0.58, 'lotes_mes' => 1],
    ];

    private const MESES_DE_HISTORICO = 6;

    private const CIDADES = ['Barras/PI', 'Uniao/PI', 'Teresina/PI', 'Altos/PI'];

    private const INSUMOS = ['Acido citrico', 'Embalagem plastica 1kg'];

    private const FOLGA_DE_INSUMOS = [
        'Acido citrico' => 1.02,
        'Embalagem plastica 1kg' => 1.20,
    ];

    private const FOLGA_DA_FRUTA_NO_MES_CORRENTE = 1.15;

    public function run(): void
    {
        if (EmpresaAtual::definida()) {
            $this->complementar();

            return;
        }

        EmpresaAtual::usar(
            Empresa::query()->orderBy('id')->firstOrFail(),
            fn () => $this->complementar(),
        );
    }

    private function complementar(): void
    {
        mt_srand(20260914);

        $hoje = CarbonImmutable::today();
        $produtos = Produto::all()->keyBy('nome');
        $materiasPrimas = MateriaPrima::all()->keyBy('nome');

        $registrante = User::where('empresa_id', EmpresaAtual::id())->orderBy('id')->firstOrFail();

        $fornecedoresFruta = Fornecedor::whereIn('nome', [
            'Sitio Boa Esperanca',
            'Fazenda Santa Rita',
            'Cooperativa dos Fruticultores do Vale',
        ])->get();

        $fornecedorInsumos = Fornecedor::where('nome', 'Distribuidora Insumos Norte')->firstOrFail();

        $planejados = $this->planejarComplemento($produtos, $hoje);

        if ($planejados === []) {
            $this->command?->info('Nada a acrescentar: todos os meses ja atingiram a meta.');

            return;
        }

        $recebimentos = $this->criarRecebimentos(
            $planejados,
            $materiasPrimas,
            $fornecedoresFruta,
            $fornecedorInsumos,
            $registrante,
        );

        foreach ($planejados as $plano) {
            $this->criarLote($plano, $recebimentos, $produtos, $registrante);
        }

        $this->call(NotaDeCompraSeeder::class);

        $this->command?->info(count($planejados).' lote(s) acrescentado(s).');
    }

    /**
     * @param  Collection<string, Produto>  $produtos
     * @return array<int, array<string, mixed>>
     */
    private function planejarComplemento($produtos, CarbonImmutable $hoje): array
    {
        $existentes = $this->lotesPorProdutoEMes();
        $planejados = [];

        for ($mesAtras = self::MESES_DE_HISTORICO - 1; $mesAtras >= 0; $mesAtras--) {
            $mes = $hoje->subMonths($mesAtras)->startOfMonth();
            $ultimoDia = min($mes->daysInMonth, $mes->isSameMonth($hoje) ? $hoje->day : $mes->daysInMonth);

            foreach (self::PERFIS as $nomeProduto => $perfil) {
                if (! $produtos->has($nomeProduto)) {
                    continue;
                }

                $chave = $nomeProduto.'|'.$mes->format('Ym');
                $faltam = $perfil['lotes_mes'] - ($existentes[$chave] ?? 0);

                for ($i = 0; $i < $faltam; $i++) {
                    $dataFabricacao = $mes->setDay(mt_rand(1, $ultimoDia));

                    if ($dataFabricacao->greaterThan($hoje)) {
                        continue;
                    }

                    $quantidadeFruta = round(mt_rand(2000, 9000) / 10, 4);
                    $rendimento = $perfil['rendimento'] + (mt_rand(-50, 50) / 1000);
                    $quantidadeProduzida = round($quantidadeFruta * $rendimento, 4);

                    $planejados[] = [
                        'produto' => $nomeProduto,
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

    /** @return array<string, int> */
    private function lotesPorProdutoEMes(): array
    {
        return Lote::query()
            ->join('produtos', 'produtos.id', '=', 'lotes.produto_id')
            ->selectRaw("produtos.nome || '|' || to_char(lotes.data_fabricacao, 'YYYYMM') as chave, count(*) as total")
            ->groupBy('chave')
            ->pluck('total', 'chave')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $planejados
     * @return array<string, Recebimento>
     */
    private function criarRecebimentos(
        array $planejados,
        $materiasPrimas,
        $fornecedoresFruta,
        Fornecedor $fornecedorInsumos,
        User $registrante,
    ): array {
        $consumoPorCompetencia = [];

        foreach ($planejados as $plano) {
            foreach ($plano['consumos'] as $nomeMp => $quantidade) {
                $chave = $nomeMp.'|'.$plano['competencia'];
                $consumoPorCompetencia[$chave] ??= ['nome' => $nomeMp, 'competencia' => $plano['competencia'], 'total' => 0];
                $consumoPorCompetencia[$chave]['total'] += $quantidade;
            }
        }

        $recebimentos = [];

        foreach ($consumoPorCompetencia as $chave => $consumo) {
            $materiaPrima = $materiasPrimas[$consumo['nome']];
            $ehInsumo = in_array($consumo['nome'], self::INSUMOS, true);
            $fornecedor = $ehInsumo ? $fornecedorInsumos : $fornecedoresFruta->random();

            $mes = CarbonImmutable::createFromFormat('Ym', $consumo['competencia'])->startOfMonth();

            $recebimentos[$chave] = Recebimento::create([
                'materia_prima_id' => $materiaPrima->id,
                'numero_lote' => $this->numeroLivre($materiaPrima, $consumo['nome'], $mes),
                'fornecedor_id' => $fornecedor->id,
                'procedencia' => $ehInsumo
                    ? 'Distribuidora Insumos Norte - Teresina/PI'
                    : $fornecedor->nome.' - '.self::CIDADES[array_rand(self::CIDADES)],
                'quantidade_recebida' => round($consumo['total'] * $this->folgaDeEstoque($consumo['nome'], $mes), 4),
                'custo_unitario' => $ehInsumo
                    ? (float) $materiaPrima->custo_unitario_referencia
                    : round((float) $materiaPrima->custo_unitario_referencia * (mt_rand(85, 115) / 100), 4),
                'data_recebimento' => $mes->setDay(1),
                'data_validade' => $this->validade($consumo['nome'], $mes),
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
                'observacoes' => mt_rand(1, 6) === 1 ? 'Fruta recebida com maturacao acima do padrao.' : null,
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
                    'principal' => $primeira,
                    'quantidade_utilizada' => $quantidade,
                    'custo_unitario' => $custoUnitario,
                    'custo_total' => round($quantidade * $custoUnitario, 2),
                ]);

                $primeira = false;
            }
        });
    }

    private function folgaDeEstoque(string $nomeMateriaPrima, CarbonImmutable $mes): float
    {
        if (isset(self::FOLGA_DE_INSUMOS[$nomeMateriaPrima])) {
            return self::FOLGA_DE_INSUMOS[$nomeMateriaPrima];
        }

        return $mes->isSameMonth(CarbonImmutable::today())
            ? self::FOLGA_DA_FRUTA_NO_MES_CORRENTE
            : 1.0;
    }

    private function numeroLivre(MateriaPrima $materiaPrima, string $nomeMateriaPrima, CarbonImmutable $mes): string
    {
        $sigla = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nomeMateriaPrima) ?: 'MP', 0, 2));

        for ($tentativa = 0; $tentativa < 200; $tentativa++) {
            $numero = sprintf('%s-%s-%03d', $sigla, $mes->format('Ym'), mt_rand(1, 999));

            $existe = Recebimento::where('materia_prima_id', $materiaPrima->id)
                ->where('numero_lote', $numero)
                ->exists();

            if (! $existe) {
                return $numero;
            }
        }

        return sprintf('%s-%s-%s', $sigla, $mes->format('Ym'), uniqid());
    }

    private function validade(string $nomeMateriaPrima, CarbonImmutable $mes): ?CarbonImmutable
    {
        return match ($nomeMateriaPrima) {
            'Embalagem plastica 1kg' => null,
            'Acido citrico' => $mes->addMonths(24),
            default => $mes->addDays(mt_rand(20, 45)),
        };
    }
}
