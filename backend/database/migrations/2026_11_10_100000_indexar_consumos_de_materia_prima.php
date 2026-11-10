<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lote_materias_primas', function (Blueprint $table) {
            $table->index('lote_id');
            $table->index('recebimento_id');
            $table->index('materia_prima_id');
        });
    }

    public function down(): void
    {
        Schema::table('lote_materias_primas', function (Blueprint $table) {
            $table->dropIndex(['lote_id']);
            $table->dropIndex(['recebimento_id']);
            $table->dropIndex(['materia_prima_id']);
        });
    }
};
