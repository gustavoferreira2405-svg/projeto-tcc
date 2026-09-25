<?php

namespace Database\Factories;

use App\Models\Expedicao;
use App\Models\ExpedicaoItem;
use App\Models\Lote;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ExpedicaoItem> */
class ExpedicaoItemFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'expedicao_id' => Expedicao::factory(),
            'lote_id' => Lote::factory(),
            'quantidade' => fake()->randomFloat(4, 1, 20),
        ];
    }
}
