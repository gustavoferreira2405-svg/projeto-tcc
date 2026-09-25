<?php

namespace Database\Seeders;

use App\Enums\PerfilUsuario;
use App\Models\User;
use App\Support\EmpresaAtual;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            ['name' => 'Gustavo', 'email' => 'administrador@polpadovale.com.br', 'role' => PerfilUsuario::Admin],
            ['name' => 'Carlos Menezes', 'email' => 'gestor@polpadovale.com.br', 'role' => PerfilUsuario::Gestor],
            ['name' => 'Joana Batista', 'email' => 'operador@polpadovale.com.br', 'role' => PerfilUsuario::Operador],
        ];

        foreach ($usuarios as $dados) {
            $usuario = User::firstOrNew(['email' => $dados['email']]);

            $usuario->fill([
                'name' => $dados['name'],
                'role' => $dados['role'],
                'password' => Hash::make('senha123'),
                'ativo' => true,
            ]);

            $usuario->empresa_id = EmpresaAtual::id();
            $usuario->email_verified_at ??= now();
            $usuario->save();
        }
    }
}
