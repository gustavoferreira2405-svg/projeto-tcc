<?php

namespace Database\Seeders;

use App\Enums\PerfilUsuario;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            ['name' => 'Ana Ribeiro', 'email' => 'admin@polpadovale.com.br', 'role' => PerfilUsuario::Admin],
            ['name' => 'Carlos Menezes', 'email' => 'gestor@polpadovale.com.br', 'role' => PerfilUsuario::Gestor],
            ['name' => 'Joana Batista', 'email' => 'operador@polpadovale.com.br', 'role' => PerfilUsuario::Operador],
        ];

        foreach ($usuarios as $usuario) {
            User::updateOrCreate(
                ['email' => $usuario['email']],
                [
                    'name' => $usuario['name'],
                    'role' => $usuario['role'],
                    'password' => Hash::make('senha123'),
                    'ativo' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
