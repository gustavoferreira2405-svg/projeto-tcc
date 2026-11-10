<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IndicesDoBancoTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> */
    private function primeirasColunasDosIndices(string $tabela): array
    {
        return array_map(
            fn (object $linha) => $linha->coluna,
            DB::select(
                'select a.attname as coluna
                   from pg_index i
                   join pg_class t on t.oid = i.indrelid
                   join pg_attribute a on a.attrelid = t.oid and a.attnum = i.indkey[0]
                  where t.relname = ?',
                [$tabela],
            ),
        );
    }

    public function test_as_chaves_dos_consumos_de_materia_prima_tem_indice(): void
    {
        $indexadas = $this->primeirasColunasDosIndices('lote_materias_primas');

        foreach (['lote_id', 'recebimento_id', 'materia_prima_id'] as $coluna) {
            $this->assertContains(
                $coluna,
                $indexadas,
                "lote_materias_primas.{$coluna} está sem índice: as somas de saldo e de consumo voltam a ler a tabela inteira.",
            );
        }
    }

    public function test_os_indices_tem_o_nome_padrao_da_migration(): void
    {
        $nomes = DB::table('pg_indexes')->where('tablename', 'lote_materias_primas')->pluck('indexname')->all();

        $this->assertEqualsCanonicalizing([
            'lote_materias_primas_pkey',
            'lote_materias_primas_lote_id_index',
            'lote_materias_primas_recebimento_id_index',
            'lote_materias_primas_materia_prima_id_index',
        ], $nomes);
    }
}
