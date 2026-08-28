<?php

namespace Database\Factories;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            // O cast 'hashed' do model cuida do hash.
            'password' => 'password',
            'role' => PerfilUsuario::Operador,
            'ativo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['role' => PerfilUsuario::Admin]);
    }

    public function gestor(): static
    {
        return $this->state(fn (array $attributes) => ['role' => PerfilUsuario::Gestor]);
    }

    public function operador(): static
    {
        return $this->state(fn (array $attributes) => ['role' => PerfilUsuario::Operador]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => ['ativo' => false]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
