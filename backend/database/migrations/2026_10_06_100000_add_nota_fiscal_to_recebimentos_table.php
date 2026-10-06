<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recebimentos', function (Blueprint $table) {
            $table->string('documento_fiscal', 60)->nullable()->after('procedencia');
            $table->string('chave_nfe', 44)->nullable()->after('documento_fiscal');

            $table->index(['empresa_id', 'chave_nfe']);
        });
    }

    public function down(): void
    {
        Schema::table('recebimentos', function (Blueprint $table) {
            $table->dropIndex(['empresa_id', 'chave_nfe']);
            $table->dropColumn(['documento_fiscal', 'chave_nfe']);
        });
    }
};
