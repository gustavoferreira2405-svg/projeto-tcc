<?php

namespace App\Services;

use App\Models\Recebimento;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CodigoRecebimentoService
{
    public const PREFIXO = 'ENT';

    public const SEQUENCIAL_MAXIMO = 999;

    public function gerar(Recebimento $recebimento): string
    {
        if ($recebimento->empresa_id === null) {
            throw new \LogicException('O recebimento precisa da empresa antes de receber o código.');
        }

        $data = $this->dataDoCodigo($recebimento);
        $sequencial = $this->proximoSequencial((int) $recebimento->empresa_id, $data);

        if ($sequencial > self::SEQUENCIAL_MAXIMO) {
            throw ValidationException::withMessages([
                'data_recebimento' => 'Limite de '.self::SEQUENCIAL_MAXIMO.' recebimentos por dia atingido em '
                    .$data->format('d/m/Y').'. Confira a data de recebimento.',
            ]);
        }

        return self::formatar($data, $sequencial);
    }

    public static function formatar(CarbonInterface $data, int $sequencial): string
    {
        return sprintf('%s-%s-%03d', self::PREFIXO, $data->format('Ymd'), $sequencial);
    }

    public function dataDoCodigo(Recebimento $recebimento): CarbonInterface
    {
        return $recebimento->data_recebimento ?? now(config('acesso.fuso'));
    }

    private function proximoSequencial(int $empresaId, CarbonInterface $data): int
    {
        $linha = DB::selectOne(<<<'SQL'
            insert into sequencias_de_codigo (empresa_id, prefixo, data, ultimo)
            values (?, ?, ?, 1)
            on conflict (empresa_id, prefixo, data)
            do update set ultimo = sequencias_de_codigo.ultimo + 1
            returning ultimo
        SQL, [$empresaId, self::PREFIXO, $data->format('Y-m-d')]);

        return (int) $linha->ultimo;
    }
}
