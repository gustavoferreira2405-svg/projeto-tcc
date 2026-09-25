<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Support\Cnpj;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cliente> */
class ClienteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'nome' => 'Mercado '.fake()->unique()->lastName(),
            'documento' => Cnpj::formatar(Cnpj::gerar()),
            'municipio' => 'Teresina',
            'uf' => 'PI',
            'contato' => fake()->numerify('(86) 9####-####'),
            'ativo' => true,
        ];
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => ['ativo' => false]);
    }
}
