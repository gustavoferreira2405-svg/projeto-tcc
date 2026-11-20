@php
    use App\Support\Formato;

    $unidade = $resumo['unidade_medida'];
    $mostrarPorProduto = $por_produto['total_itens'] > 1;
    $outros = $por_produto['outros'];
    $cortado = $por_produto['total_itens'] > count($por_produto['itens']);
    $mostrados = count($por_produto['itens']);
    $destacados = min($por_produto['destacados'], $mostrados);
    $livres = $mostrados - $destacados;
    $em = $por_produto['medida'] === 'quantidade'
        ? 'em '.$por_produto['unidade_da_medida']
        : 'em reais de matéria-prima, porque os produtos têm unidades diferentes';
    $quando = $com_periodo ? 'no período' : 'em todo o histórico';
    $maisSairam = $livres === 1
        ? "o que mais saiu para os clientes {$quando}, medido {$em}"
        : "os {$livres} que mais saíram para os clientes {$quando}, medidos {$em}";
    $quem = match (true) {
        $destacados >= $mostrados => "os {$mostrados} em destaque",
        $destacados > 0 => ($destacados === 1 ? 'o produto em destaque' : "os {$destacados} em destaque").' e '.$maisSairam,
        default => "os que mais saíram para os clientes {$quando}, medidos {$em}",
    };
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Resumo da produção</title>
<style>
@include('pdf.partes.estilo')

    .totais .nota { display: block; font-size: 7pt; color: #5c6b62; }

    .aviso {
        margin-top: 6pt;
        padding: 6pt 8pt;
        border: 1px solid #f5c98a;
        background: #fef3e2;
        color: #7a3c06;
    }

    .lotes { font-size: 7.6pt; }

    .lotes th { font-size: 6.9pt; }

    .negativo { color: #b42318; }

    .explicacao { margin: 6pt 0 0; padding-left: 12pt; color: #5c6b62; font-size: 7.4pt; }

    .nota-comparativo { margin: 4pt 0 0; color: #5c6b62; font-size: 7.4pt; }

    .outros td { font-style: italic; }

    .marca { color: #5c6b62; font-size: 6.9pt; }
</style>
</head>
<body>

@include('pdf.partes.rodape', [
    'origem' => 'Calculado a partir dos lotes registrados; nenhum valor foi digitado neste documento.',
])

@include('pdf.partes.cabecalho', [
    'rotulo' => 'Resumo da produção',
    'titulo' => $periodo,
    'subtitulo' => $produto ?? 'Todos os produtos',
])

@if ($resumo['quantidade_lotes'] === 0)
    <div class="vazio">Nenhum lote fabricado no recorte escolhido.</div>
@else
    <h2><span class="num">1</span>Indicadores</h2>
    @if ($fabricacoes)
        <div class="apoio">
            {{ $resumo['quantidade_lotes'] }} {{ $resumo['quantidade_lotes'] === 1 ? 'lote fabricado' : 'lotes fabricados' }} entre {{ $fabricacoes['primeira'] }} e {{ $fabricacoes['ultima'] }}.
        </div>
    @endif

    <table class="totais" style="margin-top: 4pt;">
        <tr>
            <td>
                <span class="rotulo">Volume produzido</span>
                <span class="valor">{{ Formato::quantidade($resumo['volume_produzido'], $unidade, 3) }}</span>
            </td>
            <td>
                <span class="rotulo">Rendimento</span>
                <span class="valor">{{ Formato::percentual($resumo['rendimento_pct']) }}</span>
            </td>
            <td>
                <span class="rotulo">Desperdício</span>
                <span class="valor">{{ Formato::percentual($resumo['desperdicio_pct']) }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="rotulo">Consumo de matéria-prima</span>
                <span class="valor">{{ Formato::quantidade($resumo['consumo_materia_prima'], null, 3) }}</span>
                <span class="nota">inclui insumos e embalagem</span>
            </td>
            <td>
                <span class="rotulo">Custo de matéria-prima</span>
                <span class="valor">{{ Formato::dinheiro($resumo['custo_materia_prima']) }}</span>
            </td>
            <td>
                <span class="rotulo">Custo de MP {{ $unidade ? 'por '.$unidade : 'por unidade' }}</span>
                <span class="valor">{{ Formato::dinheiro($resumo['custo_unitario_medio']) }}</span>
                <span class="nota">ponderado pela produção</span>
            </td>
        </tr>
    </table>

    @if ($resumo['unidades_distintas'] > 1)
        <div class="aviso">
            O recorte reúne produtos medidos em {{ $resumo['unidades_distintas'] }} unidades diferentes.
            O volume somado e o rendimento geral perdem significado físico assim; a tabela por produto abaixo
            é a leitura confiável.
        </div>
    @endif

    <ul class="explicacao">
        <li>Rendimento: volume produzido dividido pela matéria-prima principal consumida. Desperdício é o que falta para 100%.</li>
        <li>Custo de matéria-prima: quantidade consumida de cada lote de origem vezes o preço pago no recebimento.</li>
        <li>Custo por unidade do período: custo total dividido pelo volume total, e não a média dos lotes.</li>
    </ul>

    @if ($mostrarPorProduto)
        <h2><span class="num">2</span>Por produto</h2>
        @if ($cortado)
            <p class="nota-comparativo">
                Mostrando {{ $mostrados }} de {{ $por_produto['total_itens'] }} produtos: {{ $quem }}.
                Os outros estão somados na última linha{{ $outros['unidades_misturadas'] ? ', só no custo e na quantidade de lotes, porque as quantidades estão em unidades diferentes' : '' }}.
            </p>
        @endif
        <table class="grade" style="margin-top: 4pt;">
            <thead>
                <tr>
                    <th>Produto</th>
                    <th class="direita">Lotes</th>
                    <th class="direita">Produzido</th>
                    <th class="direita">Rendimento</th>
                    <th class="direita">Desperdício</th>
                    <th class="direita">Custo de MP</th>
                    <th class="direita">Custo MP por unidade</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($por_produto['itens'] as $linha)
                    <tr>
                        <td>
                            {{ $linha['rotulo'] }}
                            @if ($linha['sem_lote_no_periodo'] ?? false)
                                <span class="marca">(em destaque, sem lote no período)</span>
                            @elseif ($linha['destaque'] ?? false)
                                <span class="marca">(em destaque)</span>
                            @endif
                        </td>
                        <td class="direita">{{ $linha['quantidade_lotes'] }}</td>
                        <td class="direita">{{ Formato::quantidade($linha['volume_produzido'], $linha['unidade_medida'] ?? null, 3) }}</td>
                        <td class="direita">{{ Formato::percentual($linha['rendimento_pct']) }}</td>
                        <td class="direita">{{ Formato::percentual($linha['desperdicio_pct']) }}</td>
                        <td class="direita">{{ Formato::dinheiro($linha['custo_materia_prima']) }}</td>
                        <td class="direita">{{ Formato::dinheiro($linha['custo_unitario_medio']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            @if ($outros)
                <tfoot>
                    <tr class="outros">
                        <td>{{ $outros['rotulo'] }}</td>
                        <td class="direita">{{ $outros['quantidade_lotes'] }}</td>
                        <td class="direita">{{ Formato::quantidade($outros['volume_produzido'], $outros['unidade_medida'], 3) }}</td>
                        <td class="direita">{{ Formato::percentual($outros['rendimento_pct']) }}</td>
                        <td class="direita">{{ Formato::percentual($outros['desperdicio_pct']) }}</td>
                        <td class="direita">{{ Formato::dinheiro($outros['custo_materia_prima']) }}</td>
                        <td class="direita">{{ Formato::dinheiro($outros['custo_unitario_medio']) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    @endif

    <h2><span class="num">{{ $mostrarPorProduto ? 3 : 2 }}</span>Lotes do período</h2>
    <table class="grade lotes" style="margin-top: 4pt;">
        <thead>
            <tr>
                <th>Lote</th>
                <th>Produto</th>
                <th>Fabricação</th>
                <th class="direita">Produzido</th>
                <th class="direita">Rendimento</th>
                <th class="direita">Desperdício</th>
                <th class="direita">Custo de MP</th>
                <th class="direita">Por unidade</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($lotes as $lote)
                <tr>
                    <td class="codigo">{{ $lote['codigo_lote'] }}</td>
                    <td>{{ $lote['produto'] }}</td>
                    <td>{{ Formato::data($lote['data_fabricacao']) }}</td>
                    <td class="direita">{{ Formato::quantidade($lote['quantidade_produzida'], $lote['unidade_medida'], 3) }}</td>
                    <td class="direita">{{ Formato::percentual($lote['rendimento_pct']) }}</td>
                    <td class="direita {{ ($lote['desperdicio_pct'] ?? 0) < 0 ? 'negativo' : '' }}">{{ Formato::percentual($lote['desperdicio_pct']) }}</td>
                    <td class="direita">{{ Formato::dinheiro($lote['custo_materia_prima']) }}</td>
                    <td class="direita">{{ Formato::dinheiro($lote['custo_unitario']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

</body>
</html>
