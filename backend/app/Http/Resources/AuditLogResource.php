<?php

namespace App\Http\Resources;

use App\Models\AuditLog;
use App\Support\CamposDaAuditoria;
use App\Support\Formato;
use App\Support\NomesDaAuditoria;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
class AuditLogResource extends JsonResource
{
    private const CAMPOS_DE_CUSTO = ['custo_unitario', 'custo_unitario_referencia', 'custo_total'];

    private const LINHAS = [
        'materias_primas' => ['chave' => 'recebimento_id', 'quantidade' => 'quantidade_utilizada', 'titulo' => 'Matérias-primas consumidas'],
        'itens' => ['chave' => 'lote_id', 'quantidade' => 'quantidade', 'titulo' => 'Lotes expedidos'],
    ];

    private const ROTULOS_DA_CONFERENCIA = [
        'quantidade' => 'Quantidade recebida',
        'preco' => 'Preço pago por unidade',
        'validade' => 'Validade',
        'rendimento' => 'Rendimento',
    ];

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $veCustos = (bool) $request->user()?->can('ver-custos');
        $nomes = $request->attributes->get(NomesDaAuditoria::class) ?? NomesDaAuditoria::para([$this->resource]);

        return [
            'id' => $this->id,
            'acao' => $this->acao,
            'entidade' => $this->entidade,
            'entidade_id' => $this->entidade_id,
            'titulo' => $this->titulo($nomes),
            'usuario' => $this->whenLoaded('usuario', fn () => $this->usuario ? [
                'id' => $this->usuario->id,
                'nome' => $this->usuario->name,
                'email' => $this->usuario->email,
            ] : null),
            'ip' => $this->ip,
            'registrado_em' => $this->created_at?->toIso8601String(),

            'alteracoes' => $this->alteracoes($veCustos, $nomes),
            'linhas' => $this->linhas($veCustos),
            'conferencia' => $this->conferencia($veCustos),
        ];
    }

    /** @return array{titulo: string, itens: list<array{rotulo: string, texto: string}>}|null */
    private function conferencia(bool $veCustos): ?array
    {
        $avisos = $this->dados_novos['conferencia'] ?? null;

        if (! is_array($avisos) || $avisos === []) {
            return null;
        }

        return [
            'titulo' => 'Valores fora do costume, confirmados',
            'itens' => array_map(fn (array $aviso) => [
                'rotulo' => self::ROTULOS_DA_CONFERENCIA[$this->regraDaConferencia($aviso)] ?? 'Valor',
                'texto' => $this->textoDaConferencia($aviso, $veCustos),
            ], array_values($avisos)),
        ];
    }

    /** @param  array<string, mixed>  $aviso */
    private function regraDaConferencia(array $aviso): string
    {
        return explode('_', (string) ($aviso['codigo'] ?? ''))[0];
    }

    /** @param  array<string, mixed>  $aviso */
    private function textoDaConferencia(array $aviso, bool $veCustos): string
    {
        $valor = $aviso['valor'] ?? null;
        $costume = $aviso['costume'] ?? null;
        $unidade = $aviso['unidade'] ?? null;

        if ($valor === null || $costume === null) {
            return 'fora do costume';
        }

        return match ($this->regraDaConferencia($aviso)) {
            'quantidade' => Formato::quantidade($valor, $unidade).'; o de costume é perto de '.Formato::quantidade($costume, $unidade),
            'preco' => $veCustos
                ? Formato::dinheiroPorUnidade($valor).' por '.$unidade.'; o de costume é perto de '.Formato::dinheiroPorUnidade($costume)
                : 'fora do costume',
            'validade' => ((int) round((float) $valor) === 0 ? 'no próprio dia do recebimento' : Formato::dias($valor).' depois do recebimento')
                .'; o de costume é perto de '.Formato::dias($costume),
            'rendimento' => Formato::percentualCurto($valor).'; o de costume é perto de '.Formato::percentualCurto($costume),
            default => 'fora do costume',
        };
    }

    private function titulo(NomesDaAuditoria $nomes): string
    {
        $dados = $this->dados_novos ?? $this->dados_anteriores ?? [];

        $texto = match ($this->entidade) {
            'Lote' => $dados['codigo_lote'] ?? null,
            'Recebimento' => $dados['codigo'] ?? null,
            'Expedicao' => '#'.$this->entidade_id.(($cliente = $nomes->nome('cliente_id', $dados['cliente_id'] ?? null, $dados)) ? ', '.$cliente : ''),
            'User' => $dados['name'] ?? null,
            'Empresa' => $dados['nome_fantasia'] ?? $dados['razao_social'] ?? null,
            default => $dados['nome'] ?? null,
        };

        return is_string($texto) && $texto !== '' ? $texto : '#'.$this->entidade_id;
    }

    /** @return array<int, array{campo: string, rotulo: string, de: string|null, para: string|null}> */
    private function alteracoes(bool $veCustos, NomesDaAuditoria $nomes): array
    {
        $anteriores = $this->dados_anteriores ?? [];
        $novos = $this->dados_novos ?? [];

        $campos = array_filter(
            array_unique([...array_keys($anteriores), ...array_keys($novos)]),
            fn (string $campo) => ! CamposDaAuditoria::fora($campo)
                && ($veCustos || ! in_array($campo, self::CAMPOS_DE_CUSTO, true)),
        );

        $alteracoes = [];

        foreach ($campos as $campo) {
            $de = $anteriores[$campo] ?? null;
            $para = $novos[$campo] ?? null;

            if ($de === $para) {
                continue;
            }

            $alteracoes[] = [
                'campo' => $campo,
                'rotulo' => CamposDaAuditoria::rotulo($this->entidade, $campo) ?? $campo,
                'de' => $this->texto($campo, $de, $anteriores, $nomes),
                'para' => $this->texto($campo, $para, $novos, $nomes),
            ];
        }

        return $alteracoes;
    }

    /** @param  array<string, mixed>  $dados */
    private function texto(string $campo, mixed $valor, array $dados, NomesDaAuditoria $nomes): ?string
    {
        $unidade = $dados['unidade_medida'] ?? $nomes->unidadeDaMateriaPrima($dados['materia_prima_id'] ?? null);
        $nome = array_key_exists($campo, CamposDaAuditoria::REFERENCIAS) ? $nomes->nome($campo, $valor, $dados) : null;

        return CamposDaAuditoria::texto($campo, $valor, $unidade, $nome);
    }

    /** @return array{titulo: string, itens: list<array<string, mixed>>}|null */
    private function linhas(bool $veCustos): ?array
    {
        foreach (self::LINHAS as $lista => $config) {
            $antes = $this->dados_anteriores[$lista] ?? null;
            $depois = $this->dados_novos[$lista] ?? null;

            if (! is_array($antes) && ! is_array($depois)) {
                continue;
            }

            $itens = match ($this->acao) {
                'criou' => $this->listar($lista, $depois ?? [], $veCustos),
                'excluiu' => $this->listar($lista, $antes ?? [], $veCustos),
                default => is_array($antes) && is_array($depois) ? $this->comparar($lista, $antes, $depois, $veCustos) : [],
            };

            return ['titulo' => $config['titulo'], 'itens' => $itens];
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $linhas
     * @return list<array<string, mixed>>
     */
    private function listar(string $lista, array $linhas, bool $veCustos): array
    {
        return array_map(
            fn (array $linha) => $this->item(null, $lista, $linha, $this->detalhe($lista, $linha, $veCustos)),
            array_values($linhas),
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $antes
     * @param  array<int, array<string, mixed>>  $depois
     * @return list<array<string, mixed>>
     */
    private function comparar(string $lista, array $antes, array $depois, bool $veCustos): array
    {
        $chave = self::LINHAS[$lista]['chave'];
        $antesPorChave = collect($antes)->keyBy(fn (array $linha) => (string) ($linha[$chave] ?? ''));
        $depoisPorChave = collect($depois)->keyBy(fn (array $linha) => (string) ($linha[$chave] ?? ''));

        $chaves = $antesPorChave->keys()
            ->merge($depoisPorChave->keys())
            ->unique()
            ->sortBy(fn (string $valor) => (int) $valor)
            ->values();

        $itens = [];

        foreach ($chaves as $valor) {
            $velha = $antesPorChave->get($valor);
            $nova = $depoisPorChave->get($valor);

            if ($velha === null) {
                $itens[] = $this->item('incluiu', $lista, $nova, $this->detalhe($lista, $nova, $veCustos));
            } elseif ($nova === null) {
                $itens[] = $this->item('retirou', $lista, $velha, $this->detalhe($lista, $velha, $veCustos));
            } elseif ($mudancas = $this->mudancas($lista, $velha, $nova, $veCustos)) {
                $itens[] = $this->item('alterou', $lista, $nova, null, $mudancas);
            }
        }

        return $itens;
    }

    /**
     * @param  array<string, mixed>  $linha
     * @param  list<array{rotulo: string, de: string, para: string}>  $mudancas
     * @return array<string, mixed>
     */
    private function item(?string $situacao, string $lista, array $linha, ?string $detalhe, array $mudancas = []): array
    {
        return [
            'situacao' => $situacao,
            'descricao' => $this->descricao($lista, $linha),
            'detalhe' => $detalhe,
            'mudancas' => $mudancas,
        ];
    }

    /** @param  array<string, mixed>  $linha */
    private function descricao(string $lista, array $linha): string
    {
        if ($lista === 'itens') {
            return ($linha['lote'] ?? '#'.($linha['lote_id'] ?? '')).', '.($linha['produto'] ?? 'produto');
        }

        $texto = ($linha['materia_prima'] ?? 'Matéria-prima').', recebimento '.($linha['recebimento'] ?? '#'.($linha['recebimento_id'] ?? ''));

        return empty($linha['principal']) ? $texto : $texto.', principal';
    }

    /** @param  array<string, mixed>  $linha */
    private function detalhe(string $lista, array $linha, bool $veCustos): string
    {
        $quantidade = Formato::quantidade($linha[self::LINHAS[$lista]['quantidade']] ?? null, $linha['unidade'] ?? null);

        if ($lista !== 'materias_primas' || ! $veCustos || ! isset($linha['custo_unitario'])) {
            return $quantidade;
        }

        return $quantidade.', '.Formato::dinheiroPorUnidade($linha['custo_unitario']).' por '.($linha['unidade'] ?? 'unidade');
    }

    /**
     * @param  array<string, mixed>  $velha
     * @param  array<string, mixed>  $nova
     * @return list<array{rotulo: string, de: string, para: string}>
     */
    private function mudancas(string $lista, array $velha, array $nova, bool $veCustos): array
    {
        $campo = self::LINHAS[$lista]['quantidade'];
        $mudancas = [];

        if ($this->numerosDiferentes($velha[$campo] ?? null, $nova[$campo] ?? null)) {
            $mudancas[] = [
                'rotulo' => 'Quantidade',
                'de' => Formato::quantidade($velha[$campo] ?? null, $velha['unidade'] ?? null),
                'para' => Formato::quantidade($nova[$campo] ?? null, $nova['unidade'] ?? null),
            ];
        }

        if ($lista !== 'materias_primas') {
            return $mudancas;
        }

        if ((bool) ($velha['principal'] ?? false) !== (bool) ($nova['principal'] ?? false)) {
            $mudancas[] = [
                'rotulo' => 'Principal',
                'de' => empty($velha['principal']) ? 'não' : 'sim',
                'para' => empty($nova['principal']) ? 'não' : 'sim',
            ];
        }

        if ($veCustos && $this->numerosDiferentes($velha['custo_unitario'] ?? null, $nova['custo_unitario'] ?? null)) {
            $mudancas[] = [
                'rotulo' => 'Preço por unidade',
                'de' => Formato::dinheiroPorUnidade($velha['custo_unitario'] ?? null),
                'para' => Formato::dinheiroPorUnidade($nova['custo_unitario'] ?? null),
            ];
        }

        return $mudancas;
    }

    private function numerosDiferentes(mixed $de, mixed $para): bool
    {
        return round((float) $de, 4) !== round((float) $para, 4);
    }
}
