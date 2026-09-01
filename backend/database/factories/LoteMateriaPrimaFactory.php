<?php

namespace Database\Factories;

use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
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
            'recebimento_id' => Recebimento::factory(),
            'principal' => true,
            'quantidade_utilizada' => $quantidade,
            'custo_unitario' => $custoUnitario,
            'custo_total' => round($quantidade * $custoUnitario, 2),
            // A materia-prima acompanha o recebimento: manter os dois em
            // desacordo criaria um consumo que aponta para a origem errada.
            'materia_prima_id' => fn (array $attributes) => Recebimento::find($attributes['recebimento_id'])?->materia_prima_id,
        ];
    }

    public function secundaria(): static
    {
        return $this->state(fn (array $attributes) => ['principal' => false]);
    }

    /** Liga o consumo a um recebimento ja existente. */
    public function doRecebimento(Recebimento $recebimento): static
    {
        return $this->state(fn (array $attributes) => [
            'recebimento_id' => $recebimento->id,
            'materia_prima_id' => $recebimento->materia_prima_id,
            'custo_unitario' => $recebimento->custo_unitario,
        ]);
    }
}
