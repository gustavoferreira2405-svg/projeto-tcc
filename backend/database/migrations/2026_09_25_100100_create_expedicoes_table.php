<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expedicoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->date('data_expedicao')->index();
            $table->string('documento_fiscal', 60)->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('expedicao_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expedicao_id')->constrained('expedicoes')->cascadeOnDelete();
            $table->foreignId('lote_id')->constrained('lotes')->restrictOnDelete();
            $table->decimal('quantidade', 14, 4);
            $table->timestamps();

            $table->unique(['expedicao_id', 'lote_id']);
            $table->index('lote_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expedicao_itens');
        Schema::dropIfExists('expedicoes');
    }
};
