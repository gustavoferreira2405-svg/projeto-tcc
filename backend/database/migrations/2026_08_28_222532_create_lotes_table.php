<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lotes', function (Blueprint $table) {
            $table->id();

            $table->string('codigo_lote', 30)->unique();
            $table->foreignId('produto_id')->constrained('produtos')->restrictOnDelete();
            $table->decimal('quantidade_produzida', 14, 4);
            $table->string('unidade_medida', 10);
            $table->date('data_fabricacao')->index();
            $table->date('data_validade')->nullable();
            $table->text('observacoes')->nullable();

            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['produto_id', 'data_fabricacao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotes');
    }
};
