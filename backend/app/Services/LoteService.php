<?php

namespace App\Services;

use App\Models\Lote;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Persiste o registro do lote — a UNICA entrada de dados operacionais do
 * sistema. Rastreabilidade, custos e indicadores derivam do que e gravado aqui.
 *
 * Tudo o que pode ser calculado e calculado no servidor: o cliente nunca envia
 * codigo_lote, unidade_medida, user_id nem custo_total. Enviar seria abrir a
 * porta para um custo digitado que nao corresponde a quantidade vezes preco,
 * quebrando a derivacao.
 */
class LoteService
{
    /** Colisao de chave unica no PostgreSQL. */
    private const VIOLACAO_DE_UNICIDADE = '23505';

    private const TENTATIVAS_DE_CODIGO = 5;

    public function __construct(private readonly CodigoLoteService $codigos) {}

    /**
     * @param  array<string, mixed>  $dados
     */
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
                    // Herdada do produto: o operador nao escolhe a unidade do
                    // lote, senao o mesmo produto teria lotes em kg e em t.
                    'unidade_medida' => $produto->unidade_medida,
                    'data_fabricacao' => $dataFabricacao,
                    'data_validade' => $dados['data_validade'] ?? null,
                    'observacoes' => $dados['observacoes'] ?? null,
                    // Vem do token, nunca do payload.
                    'user_id' => $registrante->id,
                ]);

                $this->gravarMateriasPrimas($lote, $dados['materias_primas']);
                $this->gravarCustos($lote, $dados['custos'] ?? []);

                return $lote;
            });
        });
    }

    /**
     * Atualiza o lote substituindo por completo as listas de materias-primas e
     * custos. Substituir e mais seguro que casar linha a linha: um lote tem
     * poucas linhas, e uma edicao parcial mal resolvida deixaria consumo
     * fantasma no historico.
     *
     * codigo_lote e imutavel: e a ancora da rastreabilidade.
     *
     * @param  array<string, mixed>  $dados
     */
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
            $lote->custos()->delete();

            $this->gravarMateriasPrimas($lote, $dados['materias_primas']);
            $this->gravarCustos($lote, $dados['custos'] ?? []);

            return $lote->fresh();
        });
    }

    /**
     * Grava o consumo de materia-prima do lote.
     *
     * O cliente informa apenas QUAL recebimento foi consumido e QUANTO. A
     * origem (numero do lote, procedencia, fornecedor) vem do recebimento, e o
     * preco tambem — o operador nao redigita nada disso, o que elimina a
     * divergencia que existia quando cada linha repetia esses dados.
     *
     * O custo_unitario e copiado para ca de proposito: e a fotografia do preco
     * no momento do lote. Corrigir o preco de um recebimento depois nao pode
     * reescrever o custo de lotes ja fechados.
     *
     * @param  array<int, array<string, mixed>>  $linhas
     */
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
                // Denormalizado a partir do recebimento para que as agregacoes
                // por materia-prima nao precisem de mais um join.
                'materia_prima_id' => $recebimento->materia_prima_id,
                'principal' => (bool) ($linha['principal'] ?? false),
                'quantidade_utilizada' => $quantidade,
                'custo_unitario' => $custoUnitario,
                // Derivado, nunca recebido do cliente.
                'custo_total' => round($quantidade * $custoUnitario, 2),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $linhas
     */
    private function gravarCustos(Lote $lote, array $linhas): void
    {
        foreach ($linhas as $linha) {
            $lote->custos()->create([
                'tipo' => $linha['tipo'],
                'descricao' => $linha['descricao'],
                'valor' => $linha['valor'],
            ]);
        }
    }

    /**
     * O codigo do lote e sugerido lendo o ultimo sequencial do dia, o que abre
     * uma janela entre a leitura e a gravacao. Quem garante a unicidade e o
     * indice unique; aqui apenas tentamos de novo quando dois operadores
     * registram lotes do mesmo produto no mesmo instante.
     *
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

        throw new \RuntimeException('Nao foi possivel gerar um codigo de lote livre.');
    }

    private function ehColisaoDeCodigoDeLote(QueryException $erro): bool
    {
        return $erro->getCode() === self::VIOLACAO_DE_UNICIDADE
            && str_contains($erro->getMessage(), 'codigo_lote');
    }
}
