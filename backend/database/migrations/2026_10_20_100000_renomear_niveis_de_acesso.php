<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NOVOS = [
        'admin' => 'administrador',
        'gestor' => 'gerente',
        'operador' => 'funcionario',
    ];

    public function up(): void
    {
        $this->converter(self::NOVOS);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('funcionario')->change();
        });
    }

    public function down(): void
    {
        $this->converter(array_flip(self::NOVOS));

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('operador')->change();
        });
    }

    /** @param array<string, string> $mapa */
    private function converter(array $mapa): void
    {
        foreach ($mapa as $de => $para) {
            DB::table('users')->where('role', $de)->update(['role' => $para]);
        }
    }
};
