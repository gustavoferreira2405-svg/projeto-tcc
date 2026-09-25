<?php

namespace Database\Factories;

use App\Enums\OrgaoDeRegistro;
use App\Models\Empresa;
use App\Support\Cnpj;
use App\Support\EmpresaAtual;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Empresa> */
class EmpresaFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $nome = fake()->unique()->lastName();

        return [
            'razao_social' => "Agroindústria {$nome} Ltda",
            'nome_fantasia' => "Polpas {$nome}",
            'cnpj' => Cnpj::gerar(),
            'inscricao_estadual' => fake()->numerify('#########'),
            'registro_orgao' => OrgaoDeRegistro::Mapa,
            'registro_numero' => fake()->bothify('PI-######'),
            'cep' => fake()->numerify('64######'),
            'logradouro' => 'Rua '.fake()->lastName(),
            'numero' => (string) fake()->numberBetween(1, 2000),
            'complemento' => null,
            'bairro' => 'Centro',
            'municipio' => fake()->randomElement(['Teresina', 'Parnaíba', 'Picos', 'Floriano']),
            'uf' => 'PI',
            'telefone' => fake()->numerify('(86) 9####-####'),
            'email' => fake()->unique()->safeEmail(),
            'responsavel_tecnico' => fake()->name(),
            'responsavel_registro' => fake()->numerify('CRQ ########'),
        ];
    }

    public static function idPadrao(): int
    {
        return EmpresaAtual::id()
            ?? Empresa::query()->orderBy('id')->value('id')
            ?? Empresa::factory()->create()->id;
    }
}
