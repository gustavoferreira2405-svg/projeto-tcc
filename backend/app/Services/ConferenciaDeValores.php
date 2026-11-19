<?php

namespace App\Services;

use App\Exceptions\ConferenciaPendente;
use App\Models\Lote;
use App\Models\LoteMateriaPrima;
use App\Models\MateriaPrima;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Formato;
use App\Support\Limites;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class ConferenciaDeValores
{
    private const QUANDO_RECEBIDO = 'coalesce(data_recebimento, created_at::date)';

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<string>  $confirmados
     * @return list<array<string, mixed>>
     */
    public function recebimento(array $dados, ?Recebimento $atual, User $usuario, array $confirmados): array
    {
        return $this->exigirConfirmacao($this->avisosDoRecebimento($dados, $atual, $usuario), $confirmados);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @param  list<string>  $confirmados
     * @return list<array<string, mixed>>
     */
    public function lote(array $dados, ?Lote $atual, array $confirmados): array
    {
        return $this->exigirConfirmacao($this->avisosDoLote($dados, $atual), $confirmados);
    }

    /**
     * @param  list<array<string, mixed>>  $avisos
     * @param  list<string>  $confirmados
     * @return list<array<string, mixed>>
     */
    private function exigirConfirmacao(array $avisos, array $confirmados): array
    {
        if (array_diff(array_column($avisos, 'codigo'), $confirmados) !== []) {
            throw new ConferenciaPendente(array_map(
                fn (array $aviso) => Arr::only($aviso, ['codigo', 'campo', 'mensagem']),
                $avisos,
            ));
        }

        return array_map(
            fn (array $aviso) => Arr::only($aviso, ['codigo', 'campo', 'valor', 'costume', 'unidade']),
            $avisos,
        );
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return list<array<string, mixed>>
     */
    private function avisosDoRecebimento(array $dados, ?Recebimento $atual, User $usuario): array
    {
        $materia = MateriaPrima::find($dados['materia_prima_id'] ?? null);

        if ($materia === null) {
            return [];
        }

        $data = isset($dados['data_recebimento']) ? Carbon::parse($dados['data_recebimento']) : Limites::hoje();
        $mesmaMateria = $atual !== null && (int) $atual->materia_prima_id === $materia->id;
        $avisos = [];

        $quantidade = $this->numero($dados['quantidade_recebida'] ?? null);

        if ($quantidade !== null && ! ($mesmaMateria && $this->iguais($quantidade, $this->numero($atual->quantidade_recebida)))) {
            $historico = $this->historicoDoRecebimento($materia->id, $data, $atual?->id, 'quantidade_recebida', ['quantidade_recebida']);
            $comparacao = $this->comparar($quantidade, $historico, 'quantidade');

            if ($comparacao !== null) {
                $avisos[] = $this->avisoDeQuantidade($comparacao, $materia);
            }
        }

        if (array_key_exists('custo_unitario', $dados)) {
            $preco = $this->numero($dados['custo_unitario']);

            if ($preco !== null && ! ($mesmaMateria && $this->iguais($preco, $this->numero($atual->custo_unitario)))) {
                $historico = $this->historicoDoRecebimento($materia->id, $data, $atual?->id, 'custo_unitario', ['custo_unitario']);
                $comparacao = $this->comparar($preco, $historico, 'preco');

                if ($comparacao !== null) {
                    $avisos[] = $this->avisoDePreco($comparacao, $materia, $usuario->can('ver-custos'));
                }
            }
        }

        $validade = isset($dados['data_validade']) ? Carbon::parse($dados['data_validade']) : null;
        $prazo = $validade === null ? null : $this->diasEntre($data, $validade);
        $prazoAtual = $atual?->data_validade === null ? null : $this->diasEntre($atual->data_recebimento ?? $atual->created_at, $atual->data_validade);

        if ($validade !== null && ! ($mesmaMateria && $this->iguais($prazo, $prazoAtual))) {
            $historico = $this->historicoDoRecebimento(
                $materia->id,
                $data,
                $atual?->id,
                '(data_validade - data_recebimento)',
                ['data_validade', 'data_recebimento'],
            );
            $comparacao = $this->comparar($prazo, $historico, 'validade');

            if ($comparacao !== null) {
                $avisos[] = $this->avisoDeValidade($comparacao, $materia, $validade);
            }
        }

        return $avisos;
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return list<array<string, mixed>>
     */
    private function avisosDoLote(array $dados, ?Lote $atual): array
    {
        $produto = Produto::find($dados['produto_id'] ?? null);

        if ($produto === null || ! is_array($dados['materias_primas'] ?? null)) {
            return [];
        }

        $rendimento = $this->rendimento(
            (float) $dados['quantidade_produzida'],
            $produto->unidade_medida,
            $this->linhasDoPedido($dados['materias_primas']),
        );

        if ($atual !== null && (int) $atual->produto_id === $produto->id) {
            $atual->loadMissing('materiasPrimas.materiaPrima');

            if ($this->iguais($rendimento, $this->rendimentoGravado($atual))) {
                return [];
            }
        }

        $historico = $this->historicoDeRendimento($produto->id, Carbon::parse($dados['data_fabricacao']), $atual?->id);
        $comparacao = $this->comparar($rendimento, $historico, 'rendimento');

        return $comparacao === null ? [] : [$this->avisoDeRendimento($comparacao, $produto)];
    }

    /**
     * @param  list<string>  $naoNulos
     * @return list<float>
     */
    private function historicoDoRecebimento(int $materiaPrimaId, Carbon $data, ?int $idAtual, string $expressao, array $naoNulos): array
    {
        $dia = $data->toDateString();
        $quando = self::QUANDO_RECEBIDO;

        $consulta = Recebimento::query()
            ->where('materia_prima_id', $materiaPrimaId)
            ->when($idAtual !== null, fn ($registros) => $registros->whereKeyNot($idAtual))
            ->where(fn ($registros) => $registros
                ->whereRaw("{$quando} < ?", [$dia])
                ->orWhere(fn ($mesmoDia) => $mesmoDia
                    ->whereRaw("{$quando} = ?", [$dia])
                    ->when($idAtual !== null, fn ($antes) => $antes->where('id', '<', $idAtual))));

        foreach ($naoNulos as $coluna) {
            $consulta->whereNotNull($coluna);
        }

        return $consulta
            ->orderByRaw("{$quando} desc")
            ->orderByDesc('id')
            ->limit($this->tamanhoDoHistorico())
            ->selectRaw("{$expressao} as valor")
            ->toBase()
            ->pluck('valor')
            ->map(fn ($valor) => (float) $valor)
            ->all();
    }

    /** @return list<float> */
    private function historicoDeRendimento(int $produtoId, Carbon $data, ?int $idAtual): array
    {
        $dia = $data->toDateString();

        return Lote::query()
            ->where('produto_id', $produtoId)
            ->when($idAtual !== null, fn ($lotes) => $lotes->whereKeyNot($idAtual))
            ->where(fn ($lotes) => $lotes
                ->where('data_fabricacao', '<', $dia)
                ->orWhere(fn ($mesmoDia) => $mesmoDia
                    ->where('data_fabricacao', $dia)
                    ->when($idAtual !== null, fn ($antes) => $antes->where('id', '<', $idAtual))))
            ->with('materiasPrimas.materiaPrima')
            ->orderByDesc('data_fabricacao')
            ->orderByDesc('id')
            ->limit($this->tamanhoDoHistorico() * 4)
            ->get()
            ->map(fn (Lote $lote) => $this->rendimentoGravado($lote))
            ->filter(fn (?float $rendimento) => $rendimento !== null)
            ->take($this->tamanhoDoHistorico())
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $linhas
     * @return list<array{materia_prima_id: int, unidade: ?string, principal: bool, quantidade: float}>
     */
    private function linhasDoPedido(array $linhas): array
    {
        $recebimentos = Recebimento::with('materiaPrima')
            ->whereIn('id', array_filter(array_column($linhas, 'recebimento_id')))
            ->get()
            ->keyBy('id');

        $resultado = [];

        foreach ($linhas as $linha) {
            $recebimento = $recebimentos[$linha['recebimento_id'] ?? null] ?? null;

            if ($recebimento === null) {
                continue;
            }

            $resultado[] = [
                'materia_prima_id' => (int) $recebimento->materia_prima_id,
                'unidade' => $recebimento->materiaPrima?->unidade_medida,
                'principal' => filter_var($linha['principal'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'quantidade' => (float) ($linha['quantidade_utilizada'] ?? 0),
            ];
        }

        return $resultado;
    }

    private function rendimentoGravado(Lote $lote): ?float
    {
        $linhas = $lote->materiasPrimas
            ->map(fn (LoteMateriaPrima $linha) => [
                'materia_prima_id' => (int) $linha->materia_prima_id,
                'unidade' => $linha->materiaPrima?->unidade_medida,
                'principal' => (bool) $linha->principal,
                'quantidade' => (float) $linha->quantidade_utilizada,
            ])
            ->values()
            ->all();

        return $this->rendimento((float) $lote->quantidade_produzida, $lote->unidade_medida, $linhas);
    }

    /** @param  list<array{materia_prima_id: int, unidade: ?string, principal: bool, quantidade: float}>  $linhas */
    private function rendimento(float $produzido, ?string $unidadeDoProduto, array $linhas): ?float
    {
        $principal = collect($linhas)->firstWhere('principal', true);

        if ($principal === null || $principal['unidade'] === null || $principal['unidade'] !== $unidadeDoProduto) {
            return null;
        }

        $consumo = collect($linhas)->where('materia_prima_id', $principal['materia_prima_id'])->sum('quantidade');

        return $consumo > 0 ? round($produzido / $consumo * 100, 2) : null;
    }

    /**
     * @param  list<float>  $historico
     * @return array{direcao: string, valor: float, razao: float, mediana: float}|null
     */
    private function comparar(?float $valor, array $historico, string $regra): ?array
    {
        if ($valor === null || count($historico) < (int) config('conferencia.minimo')) {
            return null;
        }

        $mediana = $this->mediana($historico);

        if ($mediana <= 0) {
            return null;
        }

        $fator = (float) config("conferencia.fatores.{$regra}");
        $razao = $valor / $mediana;

        $direcao = match (true) {
            $razao > $fator => 'acima',
            $razao < 1 / $fator => 'abaixo',
            default => null,
        };

        return $direcao === null ? null : ['direcao' => $direcao, 'valor' => $valor, 'razao' => $razao, 'mediana' => $mediana];
    }

    /** @param  list<float>  $valores */
    private function mediana(array $valores): float
    {
        sort($valores);
        $meio = intdiv(count($valores), 2);

        return count($valores) % 2 === 1 ? $valores[$meio] : ($valores[$meio - 1] + $valores[$meio]) / 2;
    }

    /**
     * @param  array{direcao: string, valor: float, razao: float, mediana: float}  $comparacao
     * @return array<string, mixed>
     */
    private function avisoDeQuantidade(array $comparacao, MateriaPrima $materia): array
    {
        $unidade = $materia->unidade_medida;
        $digitado = Formato::quantidade($comparacao['valor'], $unidade);
        $costume = Formato::quantidade($comparacao['mediana'], $unidade);

        $mensagem = $comparacao['direcao'] === 'acima'
            ? "A quantidade, {$digitado}, é cerca de {$this->vezes($comparacao['razao'])} vezes o que costuma chegar de "
                ."{$materia->nome}, perto de {$costume}. Confira se a unidade é {$unidade}."
            : "A quantidade, {$digitado}, é bem menor do que costuma chegar de {$materia->nome}, perto de {$costume}. "
                ."Confira se a unidade é {$unidade} e se não faltou um zero.";

        return $this->aviso($comparacao['direcao'] === 'acima' ? 'quantidade_alta' : 'quantidade_baixa', 'quantidade_recebida', $mensagem, round($comparacao['valor'], 4), round($comparacao['mediana'], 4), $unidade);
    }

    /**
     * @param  array{direcao: string, valor: float, razao: float, mediana: float}  $comparacao
     * @return array<string, mixed>
     */
    private function avisoDePreco(array $comparacao, MateriaPrima $materia, bool $veCustos): array
    {
        $unidade = $materia->unidade_medida;
        $acima = $comparacao['direcao'] === 'acima';
        $digitado = Formato::dinheiroPorUnidade($comparacao['valor']);
        $costume = Formato::dinheiroPorUnidade($comparacao['mediana']);

        $mensagem = match (true) {
            $veCustos && $acima => "O preço, {$digitado} por {$unidade}, é cerca de {$this->vezes($comparacao['razao'])} vezes o de "
                ."costume para {$materia->nome}, {$costume}. Confira se não digitou o total da nota.",
            $veCustos => "O preço, {$digitado} por {$unidade}, é bem menor que o de costume para {$materia->nome}, {$costume}. "
                .'Confira se a vírgula está no lugar certo.',
            $acima => "O preço está muito acima do que costuma ser pago por {$materia->nome}. "
                ."Confira se digitou o preço por {$unidade}, e não o total da nota.",
            default => "O preço está muito abaixo do que costuma ser pago por {$materia->nome}. "
                ."Confira se digitou o preço por {$unidade} e se a vírgula está no lugar certo.",
        };

        return $this->aviso($acima ? 'preco_alto' : 'preco_baixo', 'custo_unitario', $mensagem, round($comparacao['valor'], 4), round($comparacao['mediana'], 4), $unidade);
    }

    /**
     * @param  array{direcao: string, valor: float, razao: float, mediana: float}  $comparacao
     * @return array<string, mixed>
     */
    private function avisoDeValidade(array $comparacao, MateriaPrima $materia, Carbon $validade): array
    {
        $dias = (int) round($comparacao['valor']);
        $quando = $dias === 0 ? 'é o próprio dia do recebimento' : 'fica '.Formato::dias($dias).' depois do recebimento';
        $costume = Formato::dias($comparacao['mediana']);
        $inicio = 'A validade, '.Formato::data($validade).", {$quando}, ";

        $mensagem = $comparacao['direcao'] === 'acima'
            ? $inicio."cerca de {$this->vezes($comparacao['razao'])} vezes o prazo de costume para {$materia->nome}, "
                ."perto de {$costume}. Confira o ano da validade."
            : $inicio."bem menos que o prazo de costume para {$materia->nome}, perto de {$costume}. Confira a data da validade.";

        return $this->aviso($comparacao['direcao'] === 'acima' ? 'validade_longa' : 'validade_curta', 'data_validade', $mensagem, $dias, round($comparacao['mediana'], 2), 'dias');
    }

    /**
     * @param  array{direcao: string, valor: float, razao: float, mediana: float}  $comparacao
     * @return array<string, mixed>
     */
    private function avisoDeRendimento(array $comparacao, Produto $produto): array
    {
        $digitado = Formato::percentualCurto($comparacao['valor']);
        $costume = Formato::percentualCurto($comparacao['mediana']);

        $mensagem = $comparacao['direcao'] === 'acima'
            ? "O rendimento, {$digitado}, é cerca de {$this->vezes($comparacao['razao'])} vezes o de costume para {$produto->nome}, "
                ."perto de {$costume}. Confira se a quantidade produzida não ganhou um zero a mais e se a matéria-prima principal está certa."
            : "O rendimento, {$digitado}, é bem menor que o de costume para {$produto->nome}, perto de {$costume}. "
                .'Confira a quantidade produzida e o consumo da matéria-prima principal.';

        return $this->aviso($comparacao['direcao'] === 'acima' ? 'rendimento_alto' : 'rendimento_baixo', 'quantidade_produzida', $mensagem, round($comparacao['valor'], 2), round($comparacao['mediana'], 2), '%');
    }

    /** @return array<string, mixed> */
    private function aviso(string $codigo, string $campo, string $mensagem, float|int $valor, float $costume, string $unidade): array
    {
        return [
            'codigo' => $codigo,
            'campo' => $campo,
            'mensagem' => $mensagem,
            'valor' => $valor,
            'costume' => $costume,
            'unidade' => $unidade,
        ];
    }

    private function vezes(float $razao): string
    {
        return number_format(round($razao), 0, ',', '.');
    }

    private function diasEntre(mixed $inicio, mixed $fim): int
    {
        return max(0, (int) round(Carbon::parse($inicio)->startOfDay()->diffInDays(Carbon::parse($fim)->startOfDay(), false)));
    }

    private function numero(mixed $valor): ?float
    {
        return $valor === null || $valor === '' ? null : (float) $valor;
    }

    private function iguais(?float $a, ?float $b): bool
    {
        return $a === null || $b === null ? $a === $b : round($a, 4) === round($b, 4);
    }

    private function tamanhoDoHistorico(): int
    {
        return (int) config('conferencia.historico');
    }
}
