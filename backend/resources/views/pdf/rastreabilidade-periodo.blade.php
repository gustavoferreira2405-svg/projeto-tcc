@php
    use App\Support\Formato;
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Relatório de rastreabilidade do período</title>
<style>
@include('pdf.partes.estilo')

    @page { margin: 14mm 14mm 18mm 14mm; }

    .grade td, .grade th { word-wrap: break-word; }

    .grade .total td {
        font-weight: bold;
        border-top: 1px solid #d3dbd6;
        background: #f6f8f6;
    }

    .lote { margin: 0 0 10pt; }

    .lote__cabeca td {
        padding: 4pt 5pt;
        background: #eef2ef;
        border-bottom: 1px solid #d3dbd6;
    }

    .lote__codigo { font-weight: bold; font-size: 9pt; }

    .lote__fora { color: #7a4b00; font-weight: bold; }

    .lote .grade td, .lote .grade th { padding: 2.5pt 5pt; }

    .lote__titulo {
        margin: 4pt 0 2pt;
        font-size: 7.2pt;
        font-weight: bold;
        color: #3f5148;
    }

    .nada { color: #5c6b62; font-size: 7.6pt; padding: 3pt 5pt; }
</style>
</head>
<body>

@include('pdf.partes.rodape', ['origem' => $aviso])

@include('pdf.partes.cabecalho', [
    'rotulo' => 'Relatório de rastreabilidade do período',
    'titulo' => $periodo,
    'subtitulo' => $produto ? 'Produto: '.$produto : 'Todos os produtos',
])

<h2><span class="num">1</span>Entrada de matéria-prima</h2>
<div class="apoio">
    Recebimentos com data no período.@if ($produto) A entrada não depende do produto escolhido.@endif
</div>

@if ($entradas === [])
    <div class="vazio">Nenhum recebimento no período.</div>
@else
    <table class="grade">
        <thead>
            <tr>
                <th style="width: 26%">Matéria-prima</th>
                <th class="direita" style="width: 16%">Recebido</th>
                <th class="direita" style="width: 12%">Recebimentos</th>
                <th>Fornecedores</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($entradas as $entrada)
                <tr>
                    <td>{{ $entrada['materia_prima'] }}</td>
                    <td class="direita">
                        {{ Formato::quantidade($entrada['quantidade'], $entrada['unidade']) }}
                        @if ($entrada['sem_quantidade'])<br><span class="secundario">{{ $entrada['sem_quantidade'] }} sem quantidade</span>@endif
                    </td>
                    <td class="direita">{{ $entrada['recebimentos'] }}</td>
                    <td>{{ $entrada['fornecedores'] ?: 'Não informado' }}</td>
                </tr>
            @endforeach
            @foreach ($totais_de_entrada as $unidade => $total)
                <tr class="total">
                    <td>Total em {{ $unidade }}</td>
                    <td class="direita">{{ Formato::quantidade($total, $unidade) }}</td>
                    <td></td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2><span class="num">2</span>Produção e expedição por produto</h2>
<div class="apoio">
    Produzido: lotes fabricados no período. Expedido: expedições com data no período, de qualquer lote.
    Saldo: tudo o que foi produzido até {{ $fim }}, menos tudo o que foi expedido até essa data.
</div>

@if ($produtos === [])
    <div class="vazio">Nenhuma produção, expedição ou saldo no período.</div>
@else
    <table class="grade">
        <thead>
            <tr>
                <th style="width: 22%">Produto</th>
                <th class="direita" style="width: 14%">Produzido no período</th>
                <th class="direita" style="width: 14%">Expedido no período</th>
                <th class="direita" style="width: 14%">Saldo em {{ $fim }}</th>
                <th>Destinos no período</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($produtos as $linha)
                <tr>
                    <td>{{ $linha['produto'] }}</td>
                    <td class="direita">{{ Formato::quantidade($linha['produzido'], $linha['unidade']) }}</td>
                    <td class="direita">{{ Formato::quantidade($linha['expedido'], $linha['unidade']) }}</td>
                    <td class="direita">{{ Formato::quantidade($linha['saldo'], $linha['unidade']) }}</td>
                    <td>{{ $linha['destinos'] ?: 'Sem expedição no período' }}</td>
                </tr>
            @endforeach
            @foreach ($totais_por_unidade as $unidade => $total)
                <tr class="total">
                    <td>Total em {{ $unidade }}</td>
                    <td class="direita">{{ Formato::quantidade($total['produzido'], $unidade) }}</td>
                    <td class="direita">{{ Formato::quantidade($total['expedido'], $unidade) }}</td>
                    <td class="direita">{{ Formato::quantidade($total['saldo'], $unidade) }}</td>
                    <td></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<h2><span class="num">3</span>Rastreabilidade por lote</h2>
<div class="apoio">
    Lotes fabricados no período e lotes com expedição no período. O destino mostra as expedições do período.
</div>

@if ($lotes === [])
    <div class="vazio">Nenhum lote fabricado ou expedido no período.</div>
@endif

@foreach ($lotes as $lote)
    <div class="lote">
        <table class="lote__cabeca">
            <tr>
                <td>
                    <span class="lote__codigo">{{ $lote['codigo_lote'] }}</span>
                    &nbsp; {{ $lote['produto'] }}
                    &nbsp; · Fabricado em {{ Formato::data($lote['data_fabricacao']) }}
                    &nbsp; · Validade {{ Formato::data($lote['data_validade']) ?: 'não informada' }}
                    &nbsp; · Produzido {{ Formato::quantidade($lote['quantidade_produzida'], $lote['unidade']) }}
                    @if ($lote['fora_do_periodo'])
                        &nbsp; · <span class="lote__fora">+ {{ $lote['fora_do_periodo'] }} {{ $lote['fora_do_periodo'] === 1 ? 'expedição' : 'expedições' }} fora do período</span>
                    @endif
                </td>
            </tr>
        </table>
        <div class="lote__titulo">Origem</div>
        @if ($lote['origens'] === [])
            <div class="nada">Sem matéria-prima registrada.</div>
        @else
            <table class="grade">
                <thead>
                    <tr>
                        <th style="width: 17%">Recebimento</th>
                        <th style="width: 20%">Matéria-prima</th>
                        <th style="width: 16%">Lote do fornecedor</th>
                        <th>Fornecedor</th>
                        <th style="width: 13%">Nota fiscal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lote['origens'] as $origem)
                        <tr>
                            <td class="codigo">{{ $origem['recebimento'] }}</td>
                            <td>{{ $origem['materia_prima'] }}</td>
                            <td>{{ $origem['lote_do_fornecedor'] ?: 'Não informado' }}</td>
                            <td>{{ $origem['fornecedor'] ?: 'Não informado' }}</td>
                            <td>{{ $origem['nota_fiscal'] ?: 'Não informada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <div class="lote__titulo">Destino no período</div>
        @if ($lote['destinos'] === [])
            <div class="nada">Sem expedição no período.</div>
        @else
            <table class="grade">
                <thead>
                    <tr>
                        <th style="width: 17%">Data</th>
                        <th style="width: 36%">Cliente</th>
                        <th>Município</th>
                        <th class="direita" style="width: 14%">Quantidade</th>
                        <th style="width: 13%">Nota fiscal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lote['destinos'] as $destino)
                        <tr>
                            <td>{{ Formato::data($destino['data']) }}</td>
                            <td>{{ $destino['cliente'] }}</td>
                            <td>{{ $destino['municipio'] ?: 'Não informado' }}</td>
                            <td class="direita">{{ Formato::quantidade($destino['quantidade'], $lote['unidade']) }}</td>
                            <td>{{ $destino['nota_fiscal'] ?: 'Não informada' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endforeach

</body>
</html>
