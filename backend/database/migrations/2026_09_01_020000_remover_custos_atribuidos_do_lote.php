<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Remove lote_custos — mao de obra, energia, agua e outros valores que o gestor
 * digitava ao registrar o lote.
 *
 * Motivo, em uma frase: era o unico dado do sistema que nao era nem fato
 * operacional nem derivacao, e sim estimativa digitada.
 *
 * Tres problemas concretos vinham dai:
 *
 * 1. O "% apurado" que a interface exibia era auto-referente. Ele comparava a
 *    parcela medida com o TOTAL LANCADO NO SISTEMA, e nao com o custo real da
 *    empresa — que o sistema nao conhece e, neste escopo, nunca conheceria.
 *
 * 2. O incentivo era invertido: um lote sem mao de obra lancada exibia 100%
 *    apurado. Quanto pior o preenchimento, melhor o indicador parecia.
 *
 * 3. Contradizia a regra de entrada unica. Consumo e producao sao fatos que o
 *    operador observa; rateio de energia por lote e criterio contabil que
 *    exigia um lancamento paralelo — exatamente o que o sistema se propoe a
 *    dispensar.
 *
 * O sistema passa a apurar apenas o custo DIRETO DE MATERIA-PRIMA, que sai por
 * medicao de quantidade_utilizada x custo_unitario e nao depende de criterio
 * nenhum. Com esse numero em maos, o gestor aplica fora do sistema o criterio
 * de rateio que ele proprio conhece.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('lote_custos');
    }

    /**
     * Recria a estrutura vazia. Os valores nao voltam: eram estimativas
     * digitadas, nao ha de onde deriva-los.
     */
    public function down(): void
    {
        Schema::create('lote_custos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lote_id')->constrained('lotes')->cascadeOnDelete();
            $table->string('tipo', 20)->index();
            $table->string('descricao', 200);
            $table->decimal('valor', 14, 2);
            $table->timestamps();
        });
    }
};
