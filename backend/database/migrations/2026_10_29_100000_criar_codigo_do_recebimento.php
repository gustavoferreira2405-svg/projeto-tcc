<?php

use App\Support\PreenchimentoDeCodigosDeRecebimento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sequencias_de_codigo', function (Blueprint $table) {
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->string('prefixo', 10);
            $table->date('data');
            $table->unsignedInteger('ultimo');

            $table->primary(['empresa_id', 'prefixo', 'data']);
        });

        Schema::table('recebimentos', function (Blueprint $table) {
            $table->string('codigo', 20)->nullable();
        });

        PreenchimentoDeCodigosDeRecebimento::executar(config('acesso.fuso'));

        DB::statement('alter table recebimentos alter column codigo set not null');

        Schema::table('recebimentos', function (Blueprint $table) {
            $table->unique(['empresa_id', 'codigo']);
        });

        DB::statement('create index recebimentos_codigo_sem_acento on recebimentos using gin (sem_acento(codigo) gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('drop index if exists recebimentos_codigo_sem_acento');

        Schema::table('recebimentos', function (Blueprint $table) {
            $table->dropUnique(['empresa_id', 'codigo']);
            $table->dropColumn('codigo');
        });

        Schema::dropIfExists('sequencias_de_codigo');
    }
};
