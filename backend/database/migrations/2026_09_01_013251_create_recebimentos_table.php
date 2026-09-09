<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recebimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_prima_id')->constrained('materias_primas')->restrictOnDelete();

            $table->string('numero_lote', 60);
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->restrictOnDelete();
            $table->string('procedencia', 200);

            $table->decimal('quantidade_recebida', 14, 4)->nullable();
            $table->decimal('custo_unitario', 14, 4);
            $table->date('data_recebimento')->nullable()->index();

            $table->date('data_validade')->nullable()->index();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['materia_prima_id', 'numero_lote']);
            $table->index('numero_lote');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recebimentos');
    }
};
