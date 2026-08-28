<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demais custos atribuidos ao lote, alem da materia-prima.
 *
 * O tipo 'materia_prima' NAO existe aqui de proposito: esse custo ja entra
 * integralmente por lote_materias_primas.custo_total. Mante-lo permitiria
 * dupla contagem no indicador "Custo por lote".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lote_custos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes')->cascadeOnDelete();
            // mao_de_obra | indireto | outro (App\Enums\TipoCusto)
            $table->string('tipo', 20)->index();
            $table->string('descricao', 200);
            $table->decimal('valor', 14, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lote_custos');
    }
};
