<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\Recebimento;
use App\Support\EmpresaAtual;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class NotaDeCompraSeeder extends Seeder
{
    public function run(): void
    {
        if (EmpresaAtual::definida()) {
            $this->numerar();

            return;
        }

        EmpresaAtual::usar(
            Empresa::query()->orderBy('id')->firstOrFail(),
            fn () => $this->numerar(),
        );
    }

    private function numerar(): void
    {
        mt_srand(20261013);

        Recebimento::query()
            ->where(fn ($consulta) => $consulta->whereNull('documento_fiscal')->orWhere('documento_fiscal', ''))
            ->orderBy('data_recebimento')
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Recebimento $recebimento) => $recebimento->fornecedor_id ?? 0)
            ->each(function (Collection $doFornecedor, int $fornecedorId) {
                $numero = 1000 + $fornecedorId * 2000 + mt_rand(1, 400);

                foreach ($doFornecedor as $recebimento) {
                    $numero += mt_rand(3, 40);
                    $recebimento->update(['documento_fiscal' => "NF-e {$numero}"]);
                }
            });
    }
}
