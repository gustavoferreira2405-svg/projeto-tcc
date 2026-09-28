<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LoteService
{
    private const VIOLACAO_DE_UNICIDADE = '23505';

    private const TENTATIVAS_DE_CODIGO = 5;

    public function __construct(private readonly CodigoLoteService $codigos) {}

    /** @param  array<string, mixed>  $dados */
    public function criar(array $dados, User $registrante): Lote
    {
        return $this->comNovaTentativaEmColisao(function () use ($dados, $registrante) {
            return DB::transaction(function () use ($dados, $registrante) {
                $produto = Produto::findOrFail($dados['produto_id']);
                $dataFabricacao = Carbon::parse($dados['data_fabricacao']);

                $lote = Lote::create([
                    'codigo_lote' => $this->codigos->gerar($produto, $dataFabricacao),
                    'produto_id' => $produto->id,
                    'quantidade_produzida' => $dados['quantidade_produzida'],

                    'unidade_medida' => $produto->unidade_medida,
                    'data_fabricacao' => $dataFabricacao,
                    'data_validade' => $dados['data_validade'] ?? null,
                    'observacoes' => $dados['observacoes'] ?? null,

                    'user_id' => $registrante->id,
                ]);

                $this->gravarMateriasPrimas($lote, $dados['materias_primas']);

                return $lote;
            });
        });
    }

    /** @param  array<string, mixed>  $dados */
    public function atualizar(Lote $lote, array $dados): Lote
    {
        return DB::transaction(function () use ($lote, $dados) {
            $produto = Produto::findOrFail($dados['produto_id']);

            $lote->update([
                'produto_id' => $produto->id,
                'quantidade_produzida' => $dados['quantidade_produzida'],
                'unidade_medida' => $produto->unidade_medida,
                'data_fabricacao' => Carbon::parse($dados['data_fabricacao']),
                'data_validade' => $dados['data_validade'] ?? null,
                'observacoes' => $dados['observacoes'] ?? null,
            ]);

            $lote->materiasPrimas()->delete();

            $this->gravarMateriasPrimas($lote, $dados['materias_primas']);

            return $lote->fresh();
        });
    }

    /** @param  array<int, array<string, mixed>>  $linhas */
    private function gravarMateriasPrimas(Lote $lote, array $linhas): void
    {
        $recebimentos = Recebimento::whereIn('id', array_column($linhas, 'recebimento_id'))
            ->get()
            ->keyBy('id');

        foreach ($linhas as $linha) {
            $recebimento = $recebimentos[$linha['recebimento_id']];
            $quantidade = (float) $linha['quantidade_utilizada'];
            $custoUnitario = (float) $recebimento->custo_unitario;

            $lote->materiasPrimas()->create([
                'recebimento_id' => $recebimento->id,

                'materia_prima_id' => $recebimento->materia_prima_id,
                'principal' => (bool) ($linha['principal'] ?? false),
                'quantidade_utilizada' => $quantidade,
                'custo_unitario' => $custoUnitario,

                'custo_total' => round($quantidade * $custoUnitario, 2),
            ]);
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $operacao
     * @return T
     */
    private function comNovaTentativaEmColisao(callable $operacao)
    {
        for ($tentativa = 1; $tentativa <= self::TENTATIVAS_DE_CODIGO; $tentativa++) {
            try {
                return $operacao();
            } catch (QueryException $erro) {
                $ultimaTentativa = $tentativa === self::TENTATIVAS_DE_CODIGO;

                if ($ultimaTentativa || ! $this->ehColisaoDeCodigoDeLote($erro)) {
                    throw $erro;
                }
            }
        }

        throw new \RuntimeException('Não foi possível gerar um código de lote livre.');
    }

    private function ehColisaoDeCodigoDeLote(QueryException $erro): bool
    {
        return $erro->getCode() === self::VIOLACAO_DE_UNICIDADE
            && str_contains($erro->getMessage(), 'codigo_lote');
    }
}
