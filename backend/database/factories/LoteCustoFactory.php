<?php

namespace Database\Factories;

use App\Enums\TipoCusto;
use App\Models\Lote;
use App\Models\LoteCusto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LoteCusto> */
class LoteCustoFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'lote_id' => Lote::factory(),
            'tipo' => fake()->randomElement(TipoCusto::cases())->value,
            'descricao' => fake()->sentence(3),
            'valor' => fake()->randomFloat(2, 10, 2000),
        ];
    }
}
