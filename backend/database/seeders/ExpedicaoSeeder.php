<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Expedicao;
use App\Models\Lote;
use App\Models\User;
use App\Support\Cnpj;
use App\Support\EmpresaAtual;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExpedicaoSeeder extends Seeder
{
    private const CLIENTES = [
        ['nome' => 'Sorveteria Gelato do Parque', 'raiz' => '41823906', 'municipio' => 'Teresina', 'contato' => '(86) 99812-4471'],
        ['nome' => 'Mercadinho São Raimundo', 'raiz' => '27561830', 'municipio' => 'União', 'contato' => '(86) 99934-1208'],
        ['nome' => 'Restaurante Sabor da Terra', 'raiz' => '33019742', 'municipio' => 'Teresina', 'contato' => '(86) 3221-8840'],
        ['nome' => 'Distribuidora Frios do Norte', 'raiz' => '19274405', 'municipio' => 'Parnaíba', 'contato' => '(86) 3322-5190'],
        ['nome' => 'Lanchonete Ponto do Suco', 'raiz' => '50817263', 'municipio' => 'Altos', 'contato' => '(86) 99477-3025'],
        ['nome' => 'Supermercado Vila Nova', 'raiz' => '36648190', 'municipio' => 'Campo Maior', 'contato' => '(86) 3252-7716'],
    ];

    private const DIAS_SEM_EXPEDIR_NO_FIM = 6;

    public function run(): void
    {
        if (EmpresaAtual::definida()) {
            $this->popular();

            return;
        }

        EmpresaAtual::usar(Empresa::query()->orderBy('id')->firstOrFail(), fn () => $this->popular());
    }

    private function popular(): void
    {
        if (Expedicao::withTrashed()->exists()) {
            $this->command?->info('Ja existem expedicoes nesta empresa. Nada a fazer.');

            return;
        }

        mt_srand(20260925);

        $clientes = $this->criarClientes();
        $registrante = User::where('empresa_id', EmpresaAtual::id())->orderBy('id')->firstOrFail();
        $lotes = Lote::query()->orderBy('data_fabricacao')->orderBy('id')->get();

        if ($lotes->isEmpty()) {
            return;
        }

        $saldo = $lotes->mapWithKeys(fn (Lote $l) => [$l->id => (float) $l->quantidade_produzida])->all();
        $notaFiscal = 4501;
        $criadas = 0;

        $data = CarbonImmutable::parse($lotes->first()->data_fabricacao)->addDays(3);
        $limite = CarbonImmutable::today()->subDays(self::DIAS_SEM_EXPEDIR_NO_FIM);

        DB::transaction(function () use (&$data, $limite, $lotes, &$saldo, $clientes, $registrante, &$notaFiscal, &$criadas) {
            while ($data->lte($limite)) {
                $disponiveis = $this->disponiveisEm($lotes, $saldo, $data);

                if ($disponiveis->isNotEmpty()) {
                    foreach ($clientes->shuffle()->take(mt_rand(1, 2)) as $cliente) {
                        $escolhidos = $this->disponiveisEm($lotes, $saldo, $data)->take(mt_rand(1, 3));

                        if ($escolhidos->isEmpty()) {
                            break;
                        }

                        $expedicao = Expedicao::create([
                            'cliente_id' => $cliente->id,
                            'data_expedicao' => $data,
                            'documento_fiscal' => sprintf('NF %06d', $notaFiscal++),
                            'user_id' => $registrante->id,
                        ]);

                        foreach ($escolhidos as $lote) {
                            $quantidade = $this->quantidadeDaEntrega($saldo[$lote->id]);
                            $saldo[$lote->id] = round($saldo[$lote->id] - $quantidade, 4);

                            $expedicao->itens()->create(['lote_id' => $lote->id, 'quantidade' => $quantidade]);
                        }

                        $criadas++;
                    }
                }

                $data = $data->addDays(mt_rand(3, 5));
            }
        });

        $this->command?->info("{$clientes->count()} cliente(s) e {$criadas} expedicao(oes) criados.");
    }

    /** @return Collection<int, Cliente> */
    private function criarClientes(): Collection
    {
        return collect(self::CLIENTES)->map(fn (array $dados) => Cliente::firstOrCreate(
            ['nome' => $dados['nome']],
            [
                'documento' => Cnpj::formatar(Cnpj::completar($dados['raiz'].'0001')),
                'municipio' => $dados['municipio'],
                'uf' => 'PI',
                'contato' => $dados['contato'],
                'ativo' => true,
            ],
        ));
    }

    /**
     * @param  Collection<int, Lote>  $lotes
     * @param  array<int, float>  $saldo
     * @return Collection<int, Lote>
     */
    private function disponiveisEm(Collection $lotes, array $saldo, CarbonImmutable $data): Collection
    {
        return $lotes
            ->filter(fn (Lote $l) => $saldo[$l->id] >= 1
                && $l->data_fabricacao->lt($data)
                && ($l->data_validade === null || $l->data_validade->gte($data)))
            ->values();
    }

    private function quantidadeDaEntrega(float $saldo): float
    {
        if ($saldo <= 60) {
            return round($saldo, 4);
        }

        return (float) floor($saldo * mt_rand(35, 70) / 100);
    }
}
