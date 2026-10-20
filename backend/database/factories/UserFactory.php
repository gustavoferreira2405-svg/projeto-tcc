<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'empresa_id' => fn () => EmpresaFactory::idPadrao(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),

            'password' => 'password',
            'role' => Role::Funcionario,
            'ativo' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function administrador(): static
    {
        return $this->state(fn (array $attributes) => ['role' => Role::Administrador]);
    }

    public function gerente(): static
    {
        return $this->state(fn (array $attributes) => ['role' => Role::Gerente]);
    }

    public function funcionario(): static
    {
        return $this->state(fn (array $attributes) => ['role' => Role::Funcionario]);
    }

    public function inativo(): static
    {
        return $this->state(fn (array $attributes) => ['ativo' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
