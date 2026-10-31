<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Expedicao;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expedicao> */
class ExpedicaoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'cliente_id' => fn (array $a) => Cliente::factory()->state(['empresa_id' => $a['empresa_id']]),
            'data_expedicao' => Limites::hoje()->toDateString(),
            'documento_fiscal' => fake()->numerify('NF ######'),
            'observacoes' => null,
            'user_id' => fn (array $a) => User::factory()->state(['empresa_id' => $a['empresa_id']]),
        ];
    }
}
