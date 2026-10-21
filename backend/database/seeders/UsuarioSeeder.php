<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use App\Support\EmpresaAtual;
use Illuminate\Database\Seeder;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('Usuários de exemplo só são criados no ambiente local.');

            return;
        }

        $empresaId = EmpresaAtual::id() ?? EmpresaSeeder::empresa()->id;

        foreach (config('acesso.usuarios_de_exemplo') as $nivel => $dados) {
            if (blank($dados['senha'])) {
                $this->command?->warn("Defina SEED_SENHA_".mb_strtoupper($nivel)." no .env para criar o usuário de exemplo {$nivel}.");

                continue;
            }

            if (User::where('email', $dados['email'])->exists()) {
                $this->command?->info("{$dados['email']} já existe e não foi alterado.");

                continue;
            }

            $usuario = new User([
                'name' => $dados['nome'],
                'email' => $dados['email'],
                'password' => $dados['senha'],
            ]);
            $usuario->forceFill([
                'role' => Role::from($nivel),
                'ativo' => true,
                'email_verified_at' => now(),
            ]);
            $usuario->empresa_id = $empresaId;
            $usuario->save();

            $this->command?->info("Criado {$dados['email']} como ".Role::from($nivel)->rotulo().'.');
        }
    }
}
