<?php

namespace Database\Factories;

use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Recebimento> */
class RecebimentoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $recebimento = fake()->dateTimeBetween('-8 months', 'now');

        return [
            'materia_prima_id' => MateriaPrima::factory(),
            'numero_lote' => strtoupper(fake()->unique()->bothify('??-####-####')),
            'fornecedor_id' => Fornecedor::factory(),
            'procedencia' => fake()->company().' - '.fake()->city(),
            'quantidade_recebida' => fake()->randomFloat(4, 500, 5000),
            'custo_unitario' => fake()->randomFloat(4, 0.5, 30),
            'data_recebimento' => $recebimento,
            'data_validade' => (clone $recebimento)->modify('+6 months'),
            'user_id' => User::factory(),
        ];
    }

    /** Recebimento reconstituido do historico: total entregue desconhecido. */
    public function semQuantidade(): static
    {
        return $this->state(fn (array $attributes) => ['quantidade_recebida' => null]);
    }

    public function comQuantidade(float $quantidade): static
    {
        return $this->state(fn (array $attributes) => ['quantidade_recebida' => $quantidade]);
    }

    public function vencendoEm(int $dias): static
    {
        return $this->state(fn (array $attributes) => [
            'data_validade' => now()->addDays($dias)->toDateString(),
        ]);
    }
}
