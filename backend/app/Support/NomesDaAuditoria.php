<?php

namespace App\Support;

use App\Models\AuditLog;

final class NomesDaAuditoria
{
    /** @var array<string, array<int, array{nome: string|null, unidade: string|null}>> */
    private array $atuais = [];

    /** @param  iterable<AuditLog>  $registros */
    public static function para(iterable $registros): self
    {
        $ids = [];

        foreach ($registros as $registro) {
            foreach ([$registro->dados_anteriores ?? [], $registro->dados_novos ?? []] as $dados) {
                foreach (array_keys(CamposDaAuditoria::REFERENCIAS) as $campo) {
                    if (isset($dados[$campo]) && is_numeric($dados[$campo])) {
                        $ids[$campo][(int) $dados[$campo]] = true;
                    }
                }
            }
        }

        $nomes = new self;

        foreach ($ids as $campo => $lista) {
            [$modelo, $coluna] = CamposDaAuditoria::REFERENCIAS[$campo];
            $colunas = $campo === 'materia_prima_id' ? ['id', $coluna, 'unidade_medida'] : ['id', $coluna];

            foreach ($modelo::query()->whereIn('id', array_keys($lista))->get($colunas) as $cadastro) {
                $nomes->atuais[$campo][$cadastro->id] = [
                    'nome' => $cadastro->{$coluna},
                    'unidade' => $cadastro->unidade_medida ?? null,
                ];
            }
        }

        return $nomes;
    }

    /** @param  array<string, mixed>  $dados */
    public function nome(string $campo, mixed $id, array $dados): ?string
    {
        if (! is_numeric($id)) {
            return null;
        }

        return $dados['_nomes'][$campo] ?? $this->atuais[$campo][(int) $id]['nome'] ?? null;
    }

    public function unidadeDaMateriaPrima(mixed $id): ?string
    {
        return is_numeric($id) ? ($this->atuais['materia_prima_id'][(int) $id]['unidade'] ?? null) : null;
    }
}
