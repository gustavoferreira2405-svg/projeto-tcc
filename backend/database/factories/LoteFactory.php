<?php

namespace Database\Factories;

use App\Models\Lote;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Lote> */
class LoteFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $dataFabricacao = fake()->dateTimeBetween('-6 months', 'now');

        return [
            'codigo_lote' => strtoupper(fake()->unique()->bothify('???-########-###')),
            'produto_id' => Produto::factory(),
            'quantidade_produzida' => fake()->randomFloat(4, 50, 1000),
            'unidade_medida' => 'kg',
            'data_fabricacao' => $dataFabricacao,
            'data_validade' => (clone $dataFabricacao)->modify('+12 months'),
            'observacoes' => null,
            'user_id' => User::factory(),
        ];
    }
}
