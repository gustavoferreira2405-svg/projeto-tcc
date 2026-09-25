<?php

namespace Database\Factories;

use App\Enums\UnidadeMedida;
use App\Models\MateriaPrima;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MateriaPrima> */
class MateriaPrimaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'nome' => ucfirst(fake()->unique()->word()).' in natura',
            'unidade_medida' => UnidadeMedida::Quilograma->value,
            'custo_unitario_referencia' => fake()->randomFloat(4, 0.5, 30),
            'ativo' => true,
        ];
    }

    public function inativa(): static
    {
        return $this->state(fn (array $attributes) => ['ativo' => false]);
    }
}
