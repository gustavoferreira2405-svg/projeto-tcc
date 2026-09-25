<?php

namespace App\Services;

use App\Models\Expedicao;
use App\Models\Lote;
use App\Models\User;
use App\Support\Formato;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpedicaoService
{
    public function __construct(private readonly ProdutoAcabadoService $produtoAcabado) {}

    /** @param  array<string, mixed>  $dados */
    public function criar(array $dados, User $registrante): Expedicao
    {
        return DB::transaction(function () use ($dados, $registrante) {
            $this->travarEConferirSaldo($dados['itens']);

            $expedicao = Expedicao::create([
                ...$this->cabecalho($dados),
                'user_id' => $registrante->id,
            ]);

            $this->gravarItens($expedicao, $dados['itens']);

            return $expedicao;
        });
    }

    /** @param  array<string, mixed>  $dados */
    public function atualizar(Expedicao $expedicao, array $dados): Expedicao
    {
        return DB::transaction(function () use ($expedicao, $dados) {
            $this->travarEConferirSaldo($dados['itens'], $expedicao->id);

            $expedicao->update($this->cabecalho($dados));
            $expedicao->itens()->delete();
            $this->gravarItens($expedicao, $dados['itens']);

            return $expedicao->fresh();
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function cabecalho(array $dados): array
    {
        return [
            'cliente_id' => $dados['cliente_id'],
            'data_expedicao' => $dados['data_expedicao'],
            'documento_fiscal' => $dados['documento_fiscal'] ?? null,
            'observacoes' => $dados['observacoes'] ?? null,
        ];
    }

    /** @param  array<int, array<string, mixed>>  $itens */
    private function gravarItens(Expedicao $expedicao, array $itens): void
    {
        foreach ($itens as $item) {
            $expedicao->itens()->create([
                'lote_id' => $item['lote_id'],
                'quantidade' => $item['quantidade'],
            ]);
        }
    }

    /** @param  array<int, array<string, mixed>>  $itens */
    private function travarEConferirSaldo(array $itens, ?int $ignorarExpedicaoId = null): void
    {
        $ids = array_map(fn ($item) => (int) $item['lote_id'], $itens);

        $lotes = Lote::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $expedido = $this->produtoAcabado->expedidoPorLote($ids, $ignorarExpedicaoId);

        foreach ($itens as $indice => $item) {
            $lote = $lotes[(int) $item['lote_id']];
            $disponivel = round((float) $lote->quantidade_produzida - ($expedido[$lote->id] ?? 0), 4);

            if ((float) $item['quantidade'] > $disponivel) {
                throw ValidationException::withMessages([
                    "itens.{$indice}.quantidade" => "Outro registro acabou de usar parte do lote {$lote->codigo_lote}. "
                        .'Agora há '.Formato::numero($disponivel)." {$lote->unidade_medida} disponíveis.",
                ]);
            }
        }
    }
}
