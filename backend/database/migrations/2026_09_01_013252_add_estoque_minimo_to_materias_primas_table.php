<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nivel minimo de estoque da materia-prima.
 *
 * E um dado de CADASTRO, nao de movimentacao: define a partir de que saldo o
 * sistema avisa. Fica nulo quando a agroindustria nao acompanha minimo para
 * aquele insumo — e nesse caso simplesmente nao ha alerta, em vez de um alerta
 * baseado em um limite inventado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materias_primas', function (Blueprint $table) {
            $table->decimal('estoque_minimo', 14, 4)->nullable()->after('custo_unitario_referencia');
        });
    }

    public function down(): void
    {
        Schema::table('materias_primas', function (Blueprint $table) {
            $table->dropColumn('estoque_minimo');
        });
    }
};
