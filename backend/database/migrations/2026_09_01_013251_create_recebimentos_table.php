<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O lote de materia-prima do fornecedor, promovido a entidade propria.
 *
 * Antes ele existia apenas como texto repetido em cada linha de consumo
 * (lote_materias_primas.lote_mp), o que trazia dois problemas: a mesma origem
 * podia ser gravada de formas diferentes em lotes diferentes, e o sistema
 * nunca sabia QUANTO havia sido recebido — so quanto havia sido consumido.
 *
 * Com esta tabela, o saldo passa a ser derivavel:
 *
 *     saldo do lote = quantidade_recebida - SOMA(quantidade_utilizada)
 *
 * O recebimento e o SEGUNDO e ultimo registro operacional do sistema. Ele nao
 * pode ser derivado da producao porque comprar materia-prima e um evento que
 * acontece antes e fora dela.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recebimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('materia_prima_id')->constrained('materias_primas')->restrictOnDelete();
            // O numero que veio na nota ou na embalagem do fornecedor.
            $table->string('numero_lote', 60);
            $table->foreignId('fornecedor_id')->nullable()->constrained('fornecedores')->restrictOnDelete();
            $table->string('procedencia', 200);
            // Nula quando o lote foi cadastrado a partir de um registro de
            // producao antigo, sem que se soubesse o total recebido. Nesse
            // caso o saldo fica indisponivel, e a interface mostra "—" em vez
            // de inventar um numero.
            $table->decimal('quantidade_recebida', 14, 4)->nullable();
            $table->decimal('custo_unitario', 14, 4);
            $table->date('data_recebimento')->nullable()->index();
            // Perecibilidade: sustenta o alerta de lote proximo do vencimento.
            $table->date('data_validade')->nullable()->index();
            $table->text('observacoes')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            // O par (materia-prima, numero do lote) identifica a origem. Sem
            // esta restricao voltariamos ao problema da origem duplicada.
            $table->unique(['materia_prima_id', 'numero_lote']);
            $table->index('numero_lote');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recebimentos');
    }
};
