<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Expedicao;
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
use RuntimeException;

/**
 * Complemento da base de demonstração para outubro e novembro de 2026, com a data
 * de referência fixa em 21/11/2026, para a demonstração não mudar com o calendário.
 *
 * 1. Zera as sobras vencidas dos recebimentos criados pelos seeders, que não têm
 *    linha na auditoria: o nunca usado sai, e no usado em parte a quantidade
 *    recebida passa a ser a consumida.
 * 2. Acrescenta recebimentos, lotes e expedições de 01/10 a 21/11, com a fruta
 *    usada antes de vencer, pela ordem de validade, e o código de lote do sistema.
 *
 * Ao fim, nada com saldo vence até 30/11, três recebimentos de fruta de novembro
 * vencem entre 1º e 15/12, o ácido cítrico e a embalagem ficam abaixo do mínimo,
 * e a Manga Tommy fica com dois recebimentos com saldo.
 */
class ComplementoOutubroNovembroSeeder extends Seeder
{
    public const REFERENCIA = '2026-11-21';

    private const INICIO = '2026-10-01';

    private const FIM_DO_CENARIO = '2026-11-30';

    private const DIAS_SEM_EXPEDIR_NO_FIM = 6;

    private const PERFIS = [
        'Polpa de Manga' => ['mp' => 'Manga Tommy in natura', 'rendimento' => 0.62, 'fruta' => [600, 950]],
        'Polpa de Acerola' => ['mp' => 'Acerola in natura', 'rendimento' => 0.55, 'fruta' => [300, 650]],
        'Polpa de Goiaba' => ['mp' => 'Goiaba in natura', 'rendimento' => 0.68, 'fruta' => [300, 650]],
        'Polpa de Caju' => ['mp' => 'Caju in natura', 'rendimento' => 0.58, 'fruta' => [600, 950]],
    ];

    /** Manga e caju em safra; acerola e goiaba no ritmo dos outros meses. */
    private const LOTES = [
        'Polpa de Manga' => ['2026-10-02', '2026-10-07', '2026-10-13', '2026-10-19', '2026-10-26', '2026-11-03', '2026-11-07', '2026-11-11', '2026-11-18'],
        'Polpa de Caju' => ['2026-10-05', '2026-10-12', '2026-10-21', '2026-10-28', '2026-11-05', '2026-11-13', '2026-11-19'],
        'Polpa de Acerola' => ['2026-10-09', '2026-10-23', '2026-11-12', '2026-11-19'],
        'Polpa de Goiaba' => ['2026-10-16', '2026-10-30', '2026-11-17'],
    ];

    /**
     * Recebimentos de novembro que ficam com saldo: abastecem os lotes listados
     * e sobram com a validade dada. Os outros lotes recebem a fruta na véspera,
     * na quantidade exata.
     */
    private const FRUTA_COM_SOBRA = [
        ['mp' => 'Manga Tommy in natura', 'recebido' => '2026-11-10', 'validade' => '2026-12-05', 'lotes' => ['Polpa de Manga|2026-11-11', 'Polpa de Manga|2026-11-18'], 'sobra' => 210],
        ['mp' => 'Acerola in natura', 'recebido' => '2026-11-11', 'validade' => '2026-12-08', 'lotes' => ['Polpa de Acerola|2026-11-12', 'Polpa de Acerola|2026-11-19'], 'sobra' => 130],
        ['mp' => 'Goiaba in natura', 'recebido' => '2026-11-16', 'validade' => '2026-12-12', 'lotes' => ['Polpa de Goiaba|2026-11-17'], 'sobra' => 160],
        ['mp' => 'Manga Tommy in natura', 'recebido' => '2026-11-19', 'validade' => '2027-01-03', 'lotes' => [], 'sobra' => 640],
    ];

    /** Compras de insumo no período. A embalagem tinha estoque de sobra e não foi comprada. */
    private const INSUMOS_COMPRADOS = [
        ['mp' => 'Acido citrico', 'recebido' => '2026-10-01', 'quantidade' => 4],
        ['mp' => 'Acido citrico', 'recebido' => '2026-11-02', 'quantidade' => 3],
    ];

    private const INSUMOS = ['Acido citrico', 'Embalagem plastica 1kg'];

    /** Lotes citados no roteiro da banca: saem em parte, mas guardam este saldo. */
    private const SALDO_GUARDADO = ['PAC-20260912-001' => 150];

    private const CIDADES = ['Barras/PI', 'Uniao/PI', 'Teresina/PI', 'Altos/PI'];

    /** @var array<int, array{recebimento: Recebimento, saldo: float}> */
    private array $estoque = [];

    /** @var array<int, int> */
    private array $notaPorFornecedor = [];

    public function run(): void
    {
        if (EmpresaAtual::definida()) {
            $this->complementar();

            return;
        }

        EmpresaAtual::usar(Empresa::query()->orderBy('id')->firstOrFail(), fn () => $this->complementar());
    }

    private function complementar(): void
    {
        if (Lote::withTrashed()->whereBetween('data_fabricacao', [self::INICIO, self::REFERENCIA])->exists()) {
            $this->command?->info('Já existem lotes de outubro ou novembro nesta empresa. Nada a fazer.');

            return;
        }

        mt_srand(20261121);

        DB::transaction(function () {
            $this->zerarSobrasVencidas();
            $this->acrescentarMovimento();
        });
    }

    private function zerarSobrasVencidas(): void
    {
        $vencidos = Recebimento::query()->comSaldo()
            ->whereNotNull('data_validade')
            ->whereDate('data_validade', '<=', self::FIM_DO_CENARIO)
            ->orderBy('codigo')
            ->get();

        foreach ($vencidos as $recebimento) {
            if (DB::table('audit_logs')->where('entidade', 'Recebimento')->where('entidade_id', $recebimento->id)->exists()) {
                throw new RuntimeException("O recebimento {$recebimento->codigo} tem linha na auditoria e não é ajustado por este seeder.");
            }

            $consumido = (float) DB::table('lote_materias_primas as c')
                ->join('lotes as l', 'l.id', '=', 'c.lote_id')
                ->where('c.recebimento_id', $recebimento->id)
                ->whereNull('l.deleted_at')
                ->sum('c.quantidade_utilizada');

            if ($consumido > 0) {
                DB::table('recebimentos')->where('id', $recebimento->id)->update(['quantidade_recebida' => round($consumido, 4)]);
                $this->command?->info("{$recebimento->codigo}: quantidade recebida igual à consumida, {$consumido}.");

                continue;
            }

            $deLoteExcluido = DB::table('lote_materias_primas')
                ->where('recebimento_id', $recebimento->id)
                ->whereIn('lote_id', Lote::onlyTrashed()->select('id'))
                ->delete();

            DB::table('recebimentos')->where('id', $recebimento->id)->delete();
            $this->command?->info("{$recebimento->codigo}: nunca usado, excluído".($deLoteExcluido ? " (com {$deLoteExcluido} linha de lote já excluído)" : '').'.');
        }
    }

    private function acrescentarMovimento(): void
    {
        $produtos = Produto::all()->keyBy('nome');
        $materiasPrimas = MateriaPrima::all()->keyBy('nome');
        $fornecedoresFruta = Fornecedor::whereIn('nome', ['Sitio Boa Esperanca', 'Fazenda Santa Rita', 'Cooperativa dos Fruticultores do Vale'])->get();
        $fornecedorInsumos = Fornecedor::where('nome', 'Distribuidora Insumos Norte')->firstOrFail();
        $registrantes = User::where('empresa_id', EmpresaAtual::id())->whereIn('role', [Role::Funcionario, Role::Gerente])->orderBy('id')->get();
        $funcionario = $registrantes->firstWhere('role', Role::Funcionario) ?? $registrantes->first();

        $this->notaPorFornecedor = DB::table('recebimentos')
            ->selectRaw("fornecedor_id, max(nullif(regexp_replace(documento_fiscal, '[^0-9]', '', 'g'), '')::int) as maior")
            ->groupBy('fornecedor_id')->pluck('maior', 'fornecedor_id')->map(fn ($n) => (int) $n)->all();

        $this->carregarEstoqueAtual();

        $lotes = $this->planejarLotes();
        $sobras = [];

        foreach (self::FRUTA_COM_SOBRA as $indice => $sobra) {
            foreach ($sobra['lotes'] as $chave) {
                $sobras[$chave] = $indice;
            }
        }

        $compras = [];

        foreach (self::FRUTA_COM_SOBRA as $indice => $sobra) {
            $total = $sobra['sobra'] + array_sum(array_map(fn ($chave) => $lotes[$chave]['fruta'], $sobra['lotes']));
            $compras[] = ['data' => $sobra['recebido'], 'mp' => $sobra['mp'], 'quantidade' => $total, 'validade' => $sobra['validade']];
        }

        foreach ($lotes as $chave => $lote) {
            if (! isset($sobras[$chave])) {
                $recebido = CarbonImmutable::parse($lote['data'])->subDay();
                $compras[] = [
                    'data' => $recebido->toDateString(),
                    'mp' => self::PERFIS[$lote['produto']]['mp'],
                    'quantidade' => $lote['fruta'],
                    'validade' => $recebido->addDays(mt_rand(20, 45))->toDateString(),
                ];
            }
        }

        foreach (self::INSUMOS_COMPRADOS as $insumo) {
            $compras[] = [
                'data' => $insumo['recebido'],
                'mp' => $insumo['mp'],
                'quantidade' => $insumo['quantidade'],
                'validade' => $insumo['mp'] === 'Acido citrico' ? CarbonImmutable::parse($insumo['recebido'])->addMonths(24)->toDateString() : null,
            ];
        }

        $eventos = [];

        foreach ($compras as $compra) {
            $eventos[] = ['data' => $compra['data'], 'ordem' => 0, 'tipo' => 'recebimento', 'dados' => $compra];
        }

        foreach ($lotes as $lote) {
            $eventos[] = ['data' => $lote['data'], 'ordem' => 1, 'tipo' => 'lote', 'dados' => $lote];
        }

        usort($eventos, fn ($a, $b) => [$a['data'], $a['ordem']] <=> [$b['data'], $b['ordem']]);

        $criados = ['recebimentos' => 0, 'lotes' => 0];

        foreach ($eventos as $evento) {
            if ($evento['tipo'] === 'recebimento') {
                $this->receber($evento['dados'], $materiasPrimas, $fornecedoresFruta, $fornecedorInsumos, $funcionario);
                $criados['recebimentos']++;
            } else {
                $this->produzir($evento['dados'], $produtos, $materiasPrimas, $registrantes);
                $criados['lotes']++;
            }
        }

        $expedicoes = $this->expedir($funcionario);

        $this->command?->info("{$criados['recebimentos']} recebimento(s), {$criados['lotes']} lote(s) e {$expedicoes} expedição(ões) acrescentados.");
    }

    /** @return array<string, array{produto: string, data: string, fruta: float}> */
    private function planejarLotes(): array
    {
        $lotes = [];

        foreach (self::LOTES as $produto => $datas) {
            [$minimo, $maximo] = self::PERFIS[$produto]['fruta'];

            foreach ($datas as $data) {
                $lotes["{$produto}|{$data}"] = [
                    'produto' => $produto,
                    'data' => $data,
                    'fruta' => round(mt_rand($minimo * 10, $maximo * 10) / 10, 4),
                ];
            }
        }

        return $lotes;
    }

    private function carregarEstoqueAtual(): void
    {
        Recebimento::query()->comSaldo()->with('materiaPrima')
            ->withSum('consumos as consumido', 'quantidade_utilizada')
            ->get()
            ->each(function (Recebimento $recebimento) {
                $this->estoque[$recebimento->id] = [
                    'recebimento' => $recebimento,
                    'saldo' => round((float) $recebimento->quantidade_recebida - (float) $recebimento->consumido, 4),
                ];
            });
    }

    /** @param  array{data: string, mp: string, quantidade: float, validade: ?string}  $compra */
    private function receber(array $compra, Collection $materiasPrimas, Collection $fornecedoresFruta, Fornecedor $fornecedorInsumos, User $registrante): void
    {
        $materiaPrima = $materiasPrimas[$compra['mp']];
        $ehInsumo = in_array($compra['mp'], self::INSUMOS, true);
        $fornecedor = $ehInsumo ? $fornecedorInsumos : $fornecedoresFruta->random();
        $data = CarbonImmutable::parse($compra['data']);
        $nota = ($this->notaPorFornecedor[$fornecedor->id] ?? (1000 + $fornecedor->id * 2000)) + mt_rand(3, 40);
        $this->notaPorFornecedor[$fornecedor->id] = $nota;
        $momento = $data->setTime(mt_rand(7, 11), mt_rand(0, 59));

        $recebimento = Recebimento::create([
            'materia_prima_id' => $materiaPrima->id,
            'numero_lote' => $this->numeroLivre($materiaPrima, $compra['mp'], $data),
            'fornecedor_id' => $fornecedor->id,
            'procedencia' => $ehInsumo
                ? 'Distribuidora Insumos Norte - Teresina/PI'
                : $fornecedor->nome.' - '.self::CIDADES[array_rand(self::CIDADES)],
            'documento_fiscal' => "NF-e {$nota}",
            'quantidade_recebida' => round($compra['quantidade'], 4),
            'custo_unitario' => $ehInsumo
                ? (float) $materiaPrima->custo_unitario_referencia
                : round((float) $materiaPrima->custo_unitario_referencia * (mt_rand(85, 115) / 100), 4),
            'data_recebimento' => $data,
            'data_validade' => $compra['validade'],
            'user_id' => $registrante->id,
            'created_at' => $momento,
            'updated_at' => $momento,
        ]);

        $this->estoque[$recebimento->id] = ['recebimento' => $recebimento->setRelation('materiaPrima', $materiaPrima), 'saldo' => round($compra['quantidade'], 4)];
    }

    /** @param  array{produto: string, data: string, fruta: float}  $plano */
    private function produzir(array $plano, Collection $produtos, Collection $materiasPrimas, Collection $registrantes): void
    {
        $perfil = self::PERFIS[$plano['produto']];
        $produto = $produtos[$plano['produto']];
        $data = CarbonImmutable::parse($plano['data']);
        $rendimento = $perfil['rendimento'] + (mt_rand(-40, 40) / 1000);
        $produzida = round($plano['fruta'] * $rendimento, 4);
        $momento = $data->setTime(mt_rand(12, 17), mt_rand(0, 59));

        $consumos = [
            $perfil['mp'] => $plano['fruta'],
            'Acido citrico' => round($produzida * 0.001, 4),
            'Embalagem plastica 1kg' => (float) ceil($produzida),
        ];

        $lote = Lote::create([
            'codigo_lote' => (new CodigoLoteService)->gerar($produto, $data),
            'produto_id' => $produto->id,
            'quantidade_produzida' => $produzida,
            'unidade_medida' => $produto->unidade_medida,
            'data_fabricacao' => $data,
            'data_validade' => $data->addMonths(12),
            'observacoes' => mt_rand(1, 6) === 1 ? 'Fruta recebida com maturacao acima do padrao.' : null,
            'user_id' => $registrantes->random()->id,
            'created_at' => $momento,
            'updated_at' => $momento,
        ]);

        $primeira = true;

        foreach ($consumos as $nomeMp => $quantidade) {
            foreach ($this->alocar($materiasPrimas[$nomeMp]->id, $quantidade, $data, $lote->codigo_lote) as [$recebimento, $parte]) {
                $custo = (float) $recebimento->custo_unitario;

                $lote->materiasPrimas()->create([
                    'recebimento_id' => $recebimento->id,
                    'materia_prima_id' => $recebimento->materia_prima_id,
                    'principal' => $primeira,
                    'quantidade_utilizada' => $parte,
                    'custo_unitario' => $custo,
                    'custo_total' => round($parte * $custo, 2),
                ]);

                $primeira = false;
            }
        }
    }

    /**
     * Tira a quantidade dos recebimentos com saldo, do que vence primeiro para o
     * último, só entre os que já chegaram e ainda valem na data de fabricação.
     *
     * @return list<array{0: Recebimento, 1: float}>
     */
    private function alocar(int $materiaPrimaId, float $quantidade, CarbonImmutable $data, string $lote): array
    {
        $candidatos = collect($this->estoque)
            ->filter(fn (array $item, int $id) => $item['saldo'] > 0
                && $item['recebimento']->materia_prima_id === $materiaPrimaId
                && $item['recebimento']->data_recebimento !== null
                && $item['recebimento']->data_recebimento->lte($data)
                && ($item['recebimento']->data_validade === null || $item['recebimento']->data_validade->gte($data)))
            ->sortBy(fn (array $item, int $id) => sprintf(
                '%s|%s|%010d',
                $item['recebimento']->data_validade?->toDateString() ?? '9999-12-31',
                $item['recebimento']->data_recebimento->toDateString(),
                $id,
            ));

        $partes = [];
        $falta = round($quantidade, 4);

        foreach ($candidatos as $id => $item) {
            if ($falta <= 0) {
                break;
            }

            $parte = round(min($falta, $item['saldo']), 4);
            $this->estoque[$id]['saldo'] = round($item['saldo'] - $parte, 4);
            $falta = round($falta - $parte, 4);
            $partes[] = [$item['recebimento'], $parte];
        }

        if ($falta > 0) {
            throw new RuntimeException("Falta {$falta} da matéria-prima {$materiaPrimaId} para o lote {$lote} em {$data->toDateString()}.");
        }

        return $partes;
    }

    private function expedir(User $registrante): int
    {
        $manuais = DB::table('audit_logs')->where('entidade', 'Expedicao')->where('acao', 'criou')->pluck('entidade_id');
        $ultimaDoSeeder = Expedicao::withTrashed()->whereNotIn('id', $manuais)->max('data_expedicao');
        $data = CarbonImmutable::parse($ultimaDoSeeder)->addDays(mt_rand(3, 5));
        $inicio = CarbonImmutable::parse(self::INICIO)->addDays(mt_rand(0, 2));
        $data = $data->lt($inicio) ? $inicio : $data;
        $limite = CarbonImmutable::parse(self::REFERENCIA)->subDays(self::DIAS_SEM_EXPEDIR_NO_FIM);

        $lotes = Lote::query()->withSum('itensExpedidos as expedido', 'quantidade')->orderBy('data_fabricacao')->orderBy('id')->get();
        $saldo = $lotes->mapWithKeys(fn (Lote $l) => [
            $l->id => round((float) $l->quantidade_produzida - (float) $l->expedido - (self::SALDO_GUARDADO[$l->codigo_lote] ?? 0), 4),
        ])->all();
        $clientes = Cliente::where('ativo', true)->orderBy('id')->get();
        $nota = (int) preg_replace('/\D/', '', (string) Expedicao::withTrashed()->max('documento_fiscal'));
        $criadas = 0;

        while ($data->lte($limite)) {
            foreach ($clientes->shuffle()->take(mt_rand(1, 2)) as $cliente) {
                $escolhidos = $lotes
                    ->filter(fn (Lote $l) => $saldo[$l->id] >= 1
                        && $l->data_fabricacao->lt($data)
                        && ($l->data_validade === null || $l->data_validade->gte($data)))
                    ->values()
                    ->take(mt_rand(1, 3));

                if ($escolhidos->isEmpty()) {
                    break;
                }

                $momento = $data->setTime(mt_rand(8, 16), mt_rand(0, 59));
                $expedicao = Expedicao::create([
                    'cliente_id' => $cliente->id,
                    'data_expedicao' => $data,
                    'documento_fiscal' => sprintf('NF %06d', ++$nota),
                    'user_id' => $registrante->id,
                    'created_at' => $momento,
                    'updated_at' => $momento,
                ]);

                foreach ($escolhidos as $lote) {
                    $quantidade = $saldo[$lote->id] <= 60 ? round($saldo[$lote->id], 4) : (float) floor($saldo[$lote->id] * mt_rand(35, 70) / 100);
                    $saldo[$lote->id] = round($saldo[$lote->id] - $quantidade, 4);
                    $expedicao->itens()->create(['lote_id' => $lote->id, 'quantidade' => $quantidade]);
                }

                $criadas++;
            }

            $data = $data->addDays(mt_rand(3, 5));
        }

        return $criadas;
    }

    private function numeroLivre(MateriaPrima $materiaPrima, string $nomeMateriaPrima, CarbonImmutable $data): string
    {
        $sigla = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nomeMateriaPrima) ?: 'MP', 0, 2));

        for ($tentativa = 0; $tentativa < 200; $tentativa++) {
            $numero = sprintf('%s-%s-%03d', $sigla, $data->format('Ym'), mt_rand(1, 999));

            if (! Recebimento::where('materia_prima_id', $materiaPrima->id)->where('numero_lote', $numero)->exists()) {
                return $numero;
            }
        }

        return sprintf('%s-%s-%s', $sigla, $data->format('Ym'), uniqid());
    }
}
