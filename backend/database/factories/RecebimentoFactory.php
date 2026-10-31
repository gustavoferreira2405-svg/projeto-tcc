<?php

namespace Database\Factories;

use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Limites;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Recebimento> */
class RecebimentoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $recebimento = fake()->dateTimeBetween('-4 months', Limites::hoje());

        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'materia_prima_id' => fn (array $a) => MateriaPrima::factory()->state(['empresa_id' => $a['empresa_id']]),
            'numero_lote' => strtoupper(fake()->unique()->bothify('??-####-####')),
            'fornecedor_id' => fn (array $a) => Fornecedor::factory()->state(['empresa_id' => $a['empresa_id']]),
            'procedencia' => fake()->company().' - '.fake()->city(),
            'quantidade_recebida' => fake()->randomFloat(4, 500, 5000),
            'custo_unitario' => fake()->randomFloat(4, 0.5, 30),
            'data_recebimento' => $recebimento,
            'data_validade' => (clone $recebimento)->modify('+6 months'),
            'user_id' => fn (array $a) => User::factory()->state(['empresa_id' => $a['empresa_id']]),
        ];
    }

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
            'data_validade' => Limites::hoje()->addDays($dias)->toDateString(),
        ]);
    }
}
