<?php

namespace Database\Factories;

use App\Enums\UnidadeMedida;
use App\Models\Produto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Produto> */
class ProdutoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'nome' => 'Polpa de '.fake()->unique()->word(),
            'unidade_medida' => UnidadeMedida::Quilograma->value,
            'descricao' => fake()->optional()->sentence(),
            'ativo' => true,
            'destaque' => false,
        ];
    }

    public function emDestaque(): static
    {
        return $this->state(fn (array $attributes) => ['destaque' => true]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => ['ativo' => false]);
    }
}
