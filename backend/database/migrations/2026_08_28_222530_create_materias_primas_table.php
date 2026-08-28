<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materias_primas', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('unidade_medida', 10);
            // Apenas pre-preenche o formulario do lote. Nao entra em nenhum calculo:
            // o custo que vale e o custo_unitario registrado na linha do lote.
            $table->decimal('custo_unitario_referencia', 14, 4)->nullable();
            $table->boolean('ativo')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materias_primas');
    }
};
