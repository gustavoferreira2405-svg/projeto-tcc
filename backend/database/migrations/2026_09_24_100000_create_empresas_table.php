<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('razao_social', 150);
            $table->string('nome_fantasia', 150)->nullable();
            $table->string('cnpj', 14)->unique();
            $table->string('inscricao_estadual', 20)->nullable();

            $table->string('registro_orgao', 10)->nullable();
            $table->string('registro_numero', 40)->nullable();

            $table->string('cep', 8);
            $table->string('logradouro', 150);
            $table->string('numero', 20);
            $table->string('complemento', 80)->nullable();
            $table->string('bairro', 80);
            $table->string('municipio', 80);
            $table->string('uf', 2);

            $table->string('telefone', 20)->nullable();
            $table->string('email', 255)->nullable();

            $table->string('responsavel_tecnico', 150)->nullable();
            $table->string('responsavel_registro', 40)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('empresas');
    }
};
