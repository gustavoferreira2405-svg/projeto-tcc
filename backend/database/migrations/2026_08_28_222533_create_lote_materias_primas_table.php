<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabela-ponte entre os tres modulos derivados. Um unico registro carrega:
 *   - o CONSUMO de materia-prima  -> indicadores 2, 3 e 4
 *   - a ORIGEM (lote_mp, procedencia, fornecedor) -> rastreabilidade
 *   - o CUSTO de materia-prima    -> indicadores 5 e 6
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lote_materias_primas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes')->cascadeOnDelete();
            $table->foreignId('materia_prima_id')->constrained('materias_primas')->restrictOnDelete();
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->restrictOnDelete();
            // Numero do lote da materia-prima recebida (ancora da rastreabilidade)
            $table->string('lote_mp', 60);
            $table->string('procedencia', 200);
            // Base de calculo do rendimento/desperdicio. Exatamente uma linha
            // por lote deve ser principal (validado em StoreLoteRequest).
            $table->boolean('principal')->default(false);
            $table->decimal('quantidade_utilizada', 14, 4);
            $table->decimal('custo_unitario', 14, 4);
            // Derivado: quantidade_utilizada * custo_unitario. Nunca digitado.
            $table->decimal('custo_total', 14, 2);
            $table->timestamps();

            // Sustenta a rastreabilidade a JUSANTE: dado um lote de MP,
            // quais lotes de producao o consumiram.
            $table->index(['materia_prima_id', 'lote_mp']);
            $table->index('lote_mp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lote_materias_primas');
    }
};
