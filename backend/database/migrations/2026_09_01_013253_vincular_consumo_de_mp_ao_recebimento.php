<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Liga cada linha de consumo ao recebimento correspondente e normaliza a origem.
 *
 * Antes, cada linha de lote_materias_primas repetia lote_mp, procedencia e
 * fornecedor_id. Se o operador digitasse a procedencia de formas diferentes em
 * dois lotes que usaram a MESMA entrega, o sistema aceitava as duas versoes.
 * Agora a origem e gravada uma vez, no recebimento.
 *
 * O que NAO migra para o recebimento e custo_unitario. Ele permanece aqui como
 * fotografia do preco no momento do lote: se alguem corrigir o preco de um
 * recebimento depois, o custo dos lotes ja registrados nao pode mudar
 * retroativamente — e fato financeiro consolidado. Ja a procedencia, se
 * corrigida, deve propagar, porque ali a correcao e do dado, nao do fato.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lote_materias_primas', function (Blueprint $table) {
            $table->foreignId('recebimento_id')->nullable()->after('lote_id')
                ->constrained('recebimentos')->restrictOnDelete();
        });

        $this->criarRecebimentosParaOsConsumosExistentes();

        Schema::table('lote_materias_primas', function (Blueprint $table) {
            // Depois do preenchimento, o vinculo passa a ser obrigatorio.
            $table->foreignId('recebimento_id')->nullable(false)->change();

            $table->dropIndex(['materia_prima_id', 'lote_mp']);
            $table->dropIndex(['lote_mp']);
            $table->dropConstrainedForeignId('fornecedor_id');
            $table->dropColumn(['lote_mp', 'procedencia']);
        });
    }

    /**
     * Cria um recebimento por par (materia-prima, lote) ja existente.
     *
     * quantidade_recebida fica nula: para um lote historico nao se sabe quanto
     * foi entregue, apenas quanto foi consumido. Inventar o total a partir do
     * consumo produziria saldo zero para todos, o que seria falso.
     */
    private function criarRecebimentosParaOsConsumosExistentes(): void
    {
        $usuarioPadrao = DB::table('users')->orderBy('id')->value('id');

        if ($usuarioPadrao === null) {
            return;
        }

        $origens = DB::table('lote_materias_primas')
            ->join('lotes', 'lotes.id', '=', 'lote_materias_primas.lote_id')
            ->select('lote_materias_primas.materia_prima_id', 'lote_materias_primas.lote_mp')
            ->selectRaw('min(lote_materias_primas.procedencia) as procedencia')
            ->selectRaw('min(lote_materias_primas.fornecedor_id) as fornecedor_id')
            ->selectRaw('min(lote_materias_primas.custo_unitario) as custo_unitario')
            ->selectRaw('min(lotes.data_fabricacao) as primeira_utilizacao')
            ->groupBy('lote_materias_primas.materia_prima_id', 'lote_materias_primas.lote_mp')
            ->get();

        foreach ($origens as $origem) {
            $recebimentoId = DB::table('recebimentos')->insertGetId([
                'materia_prima_id' => $origem->materia_prima_id,
                'numero_lote' => $origem->lote_mp,
                'fornecedor_id' => $origem->fornecedor_id,
                'procedencia' => $origem->procedencia,
                'quantidade_recebida' => null,
                'custo_unitario' => $origem->custo_unitario,
                // A entrega ocorreu, no mais tardar, no dia do primeiro uso.
                'data_recebimento' => $origem->primeira_utilizacao,
                'data_validade' => null,
                'observacoes' => 'Recebimento reconstituido a partir do historico de producao.',
                'user_id' => $usuarioPadrao,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('lote_materias_primas')
                ->where('materia_prima_id', $origem->materia_prima_id)
                ->where('lote_mp', $origem->lote_mp)
                ->update(['recebimento_id' => $recebimentoId]);
        }
    }

    public function down(): void
    {
        Schema::table('lote_materias_primas', function (Blueprint $table) {
            $table->foreignId('fornecedor_id')->nullable()->after('materia_prima_id')
                ->constrained('fornecedores')->restrictOnDelete();
            $table->string('lote_mp', 60)->default('')->after('fornecedor_id');
            $table->string('procedencia', 200)->default('')->after('lote_mp');
        });

        DB::statement('
            update lote_materias_primas lmp
               set lote_mp = r.numero_lote,
                   procedencia = r.procedencia,
                   fornecedor_id = r.fornecedor_id
              from recebimentos r
             where r.id = lmp.recebimento_id
        ');

        Schema::table('lote_materias_primas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recebimento_id');
            $table->index(['materia_prima_id', 'lote_mp']);
            $table->index('lote_mp');
        });
    }
};
