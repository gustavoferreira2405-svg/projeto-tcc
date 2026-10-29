<?php

namespace App\Support;

use App\Services\CodigoRecebimentoService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class PreenchimentoDeCodigosDeRecebimento
{
    private const LOTE_DE_GRAVACAO = 500;

    public static function executar(string $fuso): int
    {
        $pendentes = DB::select(<<<'SQL'
            with pendentes as (
                select r.id,
                       r.empresa_id,
                       coalesce(r.data_recebimento, ((r.created_at at time zone 'UTC') at time zone ?)::date) as dia
                  from recebimentos r
                 where r.codigo is null
            )
            select p.id,
                   p.empresa_id,
                   to_char(p.dia, 'YYYY-MM-DD') as dia,
                   coalesce(s.ultimo, 0) + row_number() over (partition by p.empresa_id, p.dia order by p.id) as sequencial
              from pendentes p
              left join sequencias_de_codigo s
                on s.empresa_id = p.empresa_id
               and s.prefixo = ?
               and s.data = p.dia
             order by p.empresa_id, p.dia, p.id
        SQL, [$fuso, CodigoRecebimentoService::PREFIXO]);

        if ($pendentes === []) {
            return 0;
        }

        $excedente = collect($pendentes)->first(
            fn (object $linha) => (int) $linha->sequencial > CodigoRecebimentoService::SEQUENCIAL_MAXIMO
        );

        if ($excedente !== null) {
            throw new \RuntimeException(
                'Mais de '.CodigoRecebimentoService::SEQUENCIAL_MAXIMO." recebimentos no dia {$excedente->dia}: "
                .'não há como dar código a todos.'
            );
        }

        foreach (array_chunk($pendentes, self::LOTE_DE_GRAVACAO) as $lote) {
            $valores = implode(', ', array_fill(0, count($lote), '(?::bigint, ?::varchar)'));
            $parametros = [];

            foreach ($lote as $linha) {
                $parametros[] = $linha->id;
                $parametros[] = CodigoRecebimentoService::formatar(Carbon::parse($linha->dia), (int) $linha->sequencial);
            }

            DB::update(
                "update recebimentos as r set codigo = v.codigo from (values {$valores}) as v(id, codigo) where r.id = v.id",
                $parametros,
            );
        }

        $ultimos = collect($pendentes)
            ->groupBy(fn (object $linha) => $linha->empresa_id.'|'.$linha->dia)
            ->map(fn ($linhas) => [
                'empresa_id' => (int) $linhas->first()->empresa_id,
                'data' => $linhas->first()->dia,
                'ultimo' => (int) $linhas->max('sequencial'),
            ]);

        foreach ($ultimos as $contador) {
            DB::statement(<<<'SQL'
                insert into sequencias_de_codigo (empresa_id, prefixo, data, ultimo)
                values (?, ?, ?, ?)
                on conflict (empresa_id, prefixo, data)
                do update set ultimo = greatest(sequencias_de_codigo.ultimo, excluded.ultimo)
            SQL, [$contador['empresa_id'], CodigoRecebimentoService::PREFIXO, $contador['data'], $contador['ultimo']]);
        }

        return count($pendentes);
    }
}
