<?php

namespace App\Support;

use App\Models\LoteMateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class OpcoesDeRecebimento
{
    private readonly bool $veCustos;

    public function __construct(?User $usuario, private readonly ?int $loteEmEdicao = null)
    {
        $this->veCustos = (bool) $usuario?->can('ver-custos');
    }

    /** @return Builder<Recebimento> */
    public function consulta(): Builder
    {
        return Recebimento::query()
            ->select('recebimentos.*')
            ->selectSub($this->consumido(), 'consumido')
            ->with(['materiaPrima', 'fornecedor']);
    }

    /**
     * @param  Builder<Recebimento>  $consulta
     * @return Builder<Recebimento>
     */
    public function comSaldo(Builder $consulta): Builder
    {
        return $consulta
            ->whereNotNull('recebimentos.quantidade_recebida')
            ->where('recebimentos.quantidade_recebida', '>', $this->consumido());
    }

    /** @return array<string, mixed> */
    public function item(Recebimento $recebimento): array
    {
        $recebido = $recebimento->quantidade_recebida === null ? null : (float) $recebimento->quantidade_recebida;

        return [
            'id' => $recebimento->id,
            'codigo' => $recebimento->codigo,
            'numero_lote' => $recebimento->numero_lote,
            'materia_prima' => [
                'id' => $recebimento->materiaPrima->id,
                'nome' => $recebimento->materiaPrima->nome,
                'unidade_medida' => $recebimento->materiaPrima->unidade_medida,
            ],
            'fornecedor' => $recebimento->fornecedor
                ? ['id' => $recebimento->fornecedor->id, 'nome' => $recebimento->fornecedor->nome]
                : null,
            'procedencia' => $recebimento->procedencia,
            'data_recebimento' => $recebimento->data_recebimento?->toDateString(),
            'data_validade' => $recebimento->data_validade?->toDateString(),
            'saldo' => $recebido === null
                ? null
                : Decimal::quantidade(round($recebido - (float) $recebimento->getAttribute('consumido'), 4)),
            ...($this->veCustos ? ['custo_unitario' => $recebimento->custo_unitario] : []),
        ];
    }

    /** @return Builder<LoteMateriaPrima> */
    private function consumido(): Builder
    {
        return LoteMateriaPrima::query()
            ->selectRaw('coalesce(sum(quantidade_utilizada), 0)')
            ->whereColumn('lote_materias_primas.recebimento_id', 'recebimentos.id')
            ->whereHas('lote')
            ->when($this->loteEmEdicao, fn (Builder $q) => $q->where('lote_materias_primas.lote_id', '!=', $this->loteEmEdicao));
    }
}
