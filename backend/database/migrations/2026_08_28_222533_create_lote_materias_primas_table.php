<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lote_materias_primas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes')->cascadeOnDelete();
            $table->foreignId('materia_prima_id')->constrained('materias_primas')->restrictOnDelete();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->restrictOnDelete();

            $table->string('lote_mp', 60);
            $table->string('procedencia', 200);

            $table->boolean('principal')->default(false);
            $table->decimal('quantidade_utilizada', 14, 4);
            $table->decimal('custo_unitario', 14, 4);

            $table->decimal('custo_total', 14, 2);
            $table->timestamps();

            $table->index(['materia_prima_id', 'lote_mp']);
            $table->index('lote_mp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lote_materias_primas');
    }
};
