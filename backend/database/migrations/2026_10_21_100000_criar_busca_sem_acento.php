<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** @var array<int, array{string, string}> */
    private array $indices = [
        ['produtos', 'nome'],
        ['materias_primas', 'nome'],
        ['fornecedores', 'nome'],
        ['clientes', 'nome'],
        ['clientes', 'municipio'],
        ['recebimentos', 'numero_lote'],
        ['recebimentos', 'procedencia'],
        ['lotes', 'codigo_lote'],
    ];

    public function up(): void
    {
        DB::statement('create extension if not exists unaccent');
        DB::statement('create extension if not exists pg_trgm');

        DB::statement(<<<'SQL'
            create or replace function sem_acento(texto text) returns text
            language sql immutable strict parallel safe
            as $$ select public.unaccent('public.unaccent'::regdictionary, texto) $$
        SQL);

        foreach ($this->indices as [$tabela, $coluna]) {
            DB::statement("create index {$tabela}_{$coluna}_sem_acento on {$tabela} using gin (sem_acento({$coluna}) gin_trgm_ops)");
        }
    }

    public function down(): void
    {
        foreach ($this->indices as [$tabela, $coluna]) {
            DB::statement("drop index if exists {$tabela}_{$coluna}_sem_acento");
        }

        DB::statement('drop function if exists sem_acento(text)');
    }
};
