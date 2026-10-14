<?php

namespace Database\Seeders;

use App\Support\EmpresaAtual;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(EmpresaSeeder::class);

        EmpresaAtual::usar(EmpresaSeeder::empresa(), fn () => $this->call([
            UsuarioSeeder::class,
            CadastroSeeder::class,
            LoteSeeder::class,
            NotaDeCompraSeeder::class,
            ExpedicaoSeeder::class,
        ]));
    }
}
