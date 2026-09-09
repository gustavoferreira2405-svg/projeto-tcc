<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
            $table->foreignId('recebimento_id')->nullable(false)->change();

            $table->dropIndex(['materia_prima_id', 'lote_mp']);
            $table->dropIndex(['lote_mp']);
            $table->dropConstrainedForeignId('fornecedor_id');
            $table->dropColumn(['lote_mp', 'procedencia']);
        });
    }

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
