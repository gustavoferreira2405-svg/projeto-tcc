<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Fornecedor;
use App\Models\MateriaPrima;
use App\Models\Recebimento;
use App\Models\User;
use App\Support\Cnpj;
use App\Support\Formato;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportacaoNfeService
{
    private const PALAVRAS_IGNORADAS = ['natura', 'para', 'com', 'sem', 'tipo', 'und', 'unid', 'kgs'];

    private const UNIDADES = [
        'kg' => ['KG', 'KGS', 'KILO', 'QUILO', 'QUILOGRAMA'],
        'g' => ['G', 'GR', 'GRS', 'GRAMA'],
        't' => ['T', 'TON', 'TONELADA'],
        'L' => ['L', 'LT', 'LTS', 'LITRO'],
        'mL' => ['ML'],
        'un' => ['UN', 'UND', 'UNID', 'UNIDADE', 'PC', 'PCS', 'PECA'],
        'cx' => ['CX', 'CXA', 'CAIXA'],
        'sc' => ['SC', 'SACA', 'SACO'],
        'dz' => ['DZ', 'DUZIA'],
    ];

    public function __construct(
        private readonly LeitorDeNfe $leitor,
        private readonly AuditoriaService $auditoria,
    ) {}

    /** @return array<string, mixed> */
    public function previa(string $conteudo, Empresa $empresa): array
    {
        $nota = $this->leitor->ler($conteudo);
        $cnpjDaEmpresa = Cnpj::limpar($empresa->cnpj);
        $emitidaPelaEmpresa = $nota['emitente']['documento'] === $cnpjDaEmpresa;

        if ($emitidaPelaEmpresa && $nota['tipo_operacao'] === '1') {
            throw ValidationException::withMessages([
                'arquivo' => 'Esta é uma nota de saída emitida pela própria empresa. Venda se registra em Expedições.',
            ]);
        }

        $origem = $emitidaPelaEmpresa ? $nota['destinatario'] : $nota['emitente'];

        if (! $origem || $origem['nome'] === '') {
            throw ValidationException::withMessages([
                'arquivo' => 'A nota não identifica de quem veio a mercadoria.',
            ]);
        }

        $avisos = [];
        $destinatario = $nota['destinatario'];

        if (! $emitidaPelaEmpresa && $destinatario && $destinatario['documento'] !== $cnpjDaEmpresa) {
            $avisos[] = "A nota está em nome de {$destinatario['nome']} ({$this->formatarDocumento($destinatario['documento'])}), "
                ."e não de {$empresa->nomeDeExibicao()}. Confira se é mesmo uma compra desta empresa.";
        }

        $materiasPrimas = MateriaPrima::query()->where('ativo', true)->get(['id', 'nome', 'unidade_medida']);
        $fornecedor = $this->fornecedorDaNota($origem['documento'], $origem['nome']);

        return [
            'nota' => [
                'chave' => $nota['chave'],
                'numero' => $nota['numero'],
                'serie' => $nota['serie'],
                'data_emissao' => $nota['data_emissao'],
                'documento_fiscal' => $this->documentoFiscal($nota['numero'], $nota['serie']),
                'emitida_pela_empresa' => $emitidaPelaEmpresa,
            ],
            'fornecedor' => [
                'documento' => $this->formatarDocumento($origem['documento']),
                'nome' => $origem['nome'],
                'municipio' => $origem['municipio'],
                'uf' => $origem['uf'],
                'telefone' => $origem['telefone'],
                'cadastrado' => $fornecedor ? ['id' => $fornecedor->id, 'nome' => $fornecedor->nome] : null,
            ],
            'procedencia_sugerida' => Str::limit(
                trim($origem['nome'].($origem['municipio'] ? " - {$origem['municipio']}/{$origem['uf']}" : '')),
                200,
                '',
            ),
            'ja_importada' => $this->importacaoAnterior($nota['chave']),
            'avisos' => $avisos,
            'itens' => array_map(fn (array $item) => [
                ...$item,
                'unidade_equivalente' => $this->unidadeEquivalente($item['unidade']),
                'materia_prima_sugerida' => $this->sugerirMateriaPrima($item['descricao'], $materiasPrimas),
            ], $nota['itens']),
        ];
    }

    /** @param  array<int, array<string, mixed>>  $itens */
    public function guardarLeitura(array $itens, User $usuario): string
    {
        $leitura = Str::random(40);

        Cache::put(
            self::chaveDaLeitura($usuario, $leitura),
            array_map(fn (array $item) => [
                'quantidade' => (float) $item['quantidade'],
                'valor_total' => (float) $item['valor_total'],
            ], array_values($itens)),
            now()->addMinutes((int) config('acesso.nfe_leitura_minutos')),
        );

        return $leitura;
    }

    /** @return array<int, array{quantidade: float, valor_total: float}>|null */
    public function valoresDaLeitura(User $usuario, string $leitura): ?array
    {
        $valores = Cache::get(self::chaveDaLeitura($usuario, $leitura));

        return is_array($valores) ? $valores : null;
    }

    private static function chaveDaLeitura(User $usuario, string $leitura): string
    {
        return "nfe-leitura:{$usuario->id}:{$leitura}";
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return Collection<int, Recebimento>
     */
    public function importar(array $dados, User $usuario): Collection
    {
        return DB::transaction(function () use ($dados, $usuario) {
            $fornecedorId = $dados['fornecedor_id'] ?? null;

            if (! $fornecedorId && ! empty($dados['fornecedor_novo'])) {
                $fornecedorId = $this->obterOuCadastrarFornecedor($dados['fornecedor_novo'])->id;
            }

            return collect($dados['itens'])->map(function (array $item) use ($dados, $fornecedorId, $usuario) {
                $recebimento = Recebimento::create([
                    ...$item,
                    'fornecedor_id' => $fornecedorId,
                    'documento_fiscal' => $dados['documento_fiscal'],
                    'chave_nfe' => $dados['chave_nfe'] ?? null,
                    'data_recebimento' => $dados['data_recebimento'],
                    'user_id' => $usuario->id,
                ]);

                $this->auditoria->registrarCriacao($recebimento);

                return $recebimento;
            });
        });
    }

    /** @param  array<string, mixed>  $dados */
    private function obterOuCadastrarFornecedor(array $dados): Fornecedor
    {
        $existente = $this->fornecedorDaNota($dados['documento'] ?? '', $dados['nome']);

        if ($existente) {
            return $existente;
        }

        $fornecedor = Fornecedor::create([
            'nome' => $dados['nome'],
            'documento' => filled($dados['documento'] ?? null) ? $this->formatarDocumento($dados['documento']) : null,
            'contato' => $dados['contato'] ?? null,
        ]);

        $this->auditoria->registrarCriacao($fornecedor);

        return $fornecedor;
    }

    private function fornecedorDaNota(string $documento, string $nome): ?Fornecedor
    {
        $documento = Cnpj::limpar($documento);

        if ($documento !== '') {
            $porDocumento = Fornecedor::query()
                ->whereRaw("upper(regexp_replace(coalesce(documento, ''), '[^0-9A-Za-z]', '', 'g')) = ?", [$documento])
                ->first();

            if ($porDocumento) {
                return $porDocumento;
            }
        }

        return Fornecedor::query()->whereRaw('lower(nome) = lower(?)', [trim($nome)])->first();
    }

    /** @return array{recebimentos: int, em: string}|null */
    private function importacaoAnterior(?string $chave): ?array
    {
        if (! $chave) {
            return null;
        }

        $anteriores = Recebimento::query()->where('chave_nfe', $chave)->orderBy('created_at')->get(['id', 'created_at']);

        return $anteriores->isEmpty() ? null : [
            'recebimentos' => $anteriores->count(),
            'em' => Formato::data($anteriores->first()->created_at->setTimezone(config('app.fuso_de_exibicao'))),
        ];
    }

    private function documentoFiscal(string $numero, string $serie): string
    {
        $numero = ltrim($numero, '0') ?: '0';

        return in_array(ltrim($serie, '0'), ['', '1'], true)
            ? "NF-e {$numero}"
            : "NF-e {$numero} série {$serie}";
    }

    private function formatarDocumento(string $documento): string
    {
        $limpo = Cnpj::limpar($documento);

        if (strlen($limpo) === 11 && ctype_digit($limpo)) {
            return preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $limpo);
        }

        return Cnpj::formatar($limpo);
    }

    private function unidadeEquivalente(string $unidade): ?string
    {
        $unidade = strtoupper(Str::ascii(trim($unidade)));

        foreach (self::UNIDADES as $doSistema => $sinonimos) {
            if (in_array($unidade, $sinonimos, true)) {
                return $doSistema;
            }
        }

        return null;
    }

    /** @param  Collection<int, MateriaPrima>  $materiasPrimas */
    private function sugerirMateriaPrima(string $descricao, Collection $materiasPrimas): ?int
    {
        $palavrasDoItem = $this->palavras($descricao);
        $melhor = null;
        $maiorAcerto = 0;
        $empatou = false;

        foreach ($materiasPrimas as $materiaPrima) {
            $acertos = count(array_intersect($this->palavras($materiaPrima->nome), $palavrasDoItem));

            if ($acertos > $maiorAcerto) {
                [$melhor, $maiorAcerto, $empatou] = [$materiaPrima->id, $acertos, false];
            } elseif ($acertos > 0 && $acertos === $maiorAcerto) {
                $empatou = true;
            }
        }

        return $empatou ? null : $melhor;
    }

    /** @return array<int, string> */
    private function palavras(string $texto): array
    {
        $partes = preg_split('/[^a-z0-9]+/', Str::lower(Str::ascii($texto)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $partes,
            fn (string $parte) => strlen($parte) >= 3
                && ! ctype_digit($parte)
                && ! in_array($parte, self::PALAVRAS_IGNORADAS, true),
        )));
    }
}
