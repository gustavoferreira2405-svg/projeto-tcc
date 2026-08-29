<?php

namespace Database\Factories;

use App\Models\Fornecedor;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LoteMateriaPrima> */
class LoteMateriaPrimaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $quantidade = fake()->randomFloat(4, 100, 2000);
        $custoUnitario = fake()->randomFloat(4, 0.5, 30);

        return [
            'lote_id' => Lote::factory(),
            'materia_prima_id' => MateriaPrima::factory(),
            'fornecedor_id' => Fornecedor::factory(),
            'lote_mp' => strtoupper(fake()->bothify('??-####-####')),
            'procedencia' => fake()->company().' - '.fake()->city(),
            'principal' => true,
            'quantidade_utilizada' => $quantidade,
            'custo_unitario' => $custoUnitario,
            'custo_total' => round($quantidade * $custoUnitario, 2),
        ];
    }

    public function secundaria(): static
    {
        return $this->state(fn (array $attributes) => ['principal' => false]);
    }
}
