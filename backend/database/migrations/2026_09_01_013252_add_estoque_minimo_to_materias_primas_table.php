<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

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
