<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABELAS = [
        'users',
        'produtos',
        'materias_primas',
        'fornecedores',
        'recebimentos',
        'lotes',
    ];

    public function up(): void
    {
        foreach ([...self::TABELAS, 'audit_logs'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->foreignId('empresa_id')->nullable()->after('id')
                    ->constrained('empresas')->restrictOnDelete();
            });
        }

        $this->vincularDadosExistentes();

        foreach (self::TABELAS as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->foreignId('empresa_id')->nullable(false)->change();
            });
        }

        Schema::table('lotes', function (Blueprint $table) {
            $table->dropUnique(['codigo_lote']);
            $table->unique(['empresa_id', 'codigo_lote']);
        });
    }

    public function down(): void
    {
        Schema::table('lotes', function (Blueprint $table) {
            $table->dropUnique(['empresa_id', 'codigo_lote']);
            $table->unique('codigo_lote');
        });

        foreach ([...self::TABELAS, 'audit_logs'] as $tabela) {
            Schema::table($tabela, function (Blueprint $table) {
                $table->dropConstrainedForeignId('empresa_id');
            });
        }
    }

    private function vincularDadosExistentes(): void
    {
        $haDados = collect(self::TABELAS)->contains(fn (string $tabela) => DB::table($tabela)->exists());

        if (! $haDados) {
            return;
        }

        $empresaId = DB::table('empresas')->insertGetId([
            'razao_social' => 'Polpa do Vale Agroindústria Ltda',
            'nome_fantasia' => 'Polpa do Vale',
            'cnpj' => '11222333000181',
            'inscricao_estadual' => '194602849',
            'registro_orgao' => 'MAPA',
            'registro_numero' => 'PI-001234',
            'cep' => '64120000',
            'logradouro' => 'Rodovia PI-112',
            'numero' => 'km 8',
            'complemento' => null,
            'bairro' => 'Zona Rural',
            'municipio' => 'União',
            'uf' => 'PI',
            'telefone' => '(86) 3242-1100',
            'email' => 'contato@polpadovale.com.br',
            'responsavel_tecnico' => null,
            'responsavel_registro' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([...self::TABELAS, 'audit_logs'] as $tabela) {
            DB::table($tabela)->whereNull('empresa_id')->update(['empresa_id' => $empresaId]);
        }
    }
};
