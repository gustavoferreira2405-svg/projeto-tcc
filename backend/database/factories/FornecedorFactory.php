<?php

namespace Database\Factories;

use App\Models\Fornecedor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Fornecedor> */
class FornecedorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'nome' => 'Fazenda '.fake()->unique()->lastName(),
            'documento' => fake()->unique()->numerify('##.###.###/0001-##'),
            'contato' => fake()->phoneNumber(),
        ];
    }
}
