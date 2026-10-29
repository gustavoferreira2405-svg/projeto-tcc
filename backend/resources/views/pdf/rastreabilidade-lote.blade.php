@php
    use App\Support\Formato;

    $unidade = $lote->unidade_medida;
    $saldo = (float) $resumo['saldo_produto'];
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Rastreabilidade do lote {{ $lote->codigo_lote }}</title>
<style>
@include('pdf.partes.estilo')

    .ficha td {
        padding: 4pt 6pt;
        border: 1px solid #d3dbd6;
        vertical-align: top;
    }

    .ficha .rotulo {
        display: block;
        font-size: 7pt;
        color: #5c6b62;
    }

    .ficha .valor { font-weight: bold; }

    .principal {
        font-size: 6.8pt;
        font-weight: bold;
        color: #1f6b3b;
    }
</style>
</head>
<body>

@include('pdf.partes.rodape', [
    'origem' => 'Gerado a partir dos registros de recebimento, produção e expedição; nenhum dado foi digitado neste documento.',
])

@include('pdf.partes.cabecalho', [
    'rotulo' => 'Relatório de rastreabilidade',
    'titulo' => $lote->codigo_lote,
    'subtitulo' => $lote->produto->nome,
])

<h2><span class="num">1</span>Produto</h2>
<table class="ficha">
    <tr>
        <td><span class="rotulo">Produto</span><span class="valor">{{ $lote->produto->nome }}</span></td>
        <td><span class="rotulo">Lote</span><span class="valor">{{ $lote->codigo_lote }}</span></td>
        <td><span class="rotulo">Quantidade produzida</span><span class="valor">{{ Formato::quantidade($lote->quantidade_produzida, $unidade) }}</span></td>
    </tr>
    <tr>
        <td><span class="rotulo">Fabricação</span>{{ Formato::data($lote->data_fabricacao) }}</td>
        <td><span class="rotulo">Validade</span>{{ Formato::data($lote->data_validade) ?: 'Não informada' }}</td>
        <td><span class="rotulo">Registrado por</span>{{ $lote->usuario?->name ?? '—' }}</td>
    </tr>
    @if ($lote->observacoes)
        <tr>
            <td colspan="3"><span class="rotulo">Observações</span>{{ $lote->observacoes }}</td>
        </tr>
    @endif
</table>

<table class="totais" style="margin-top: 6pt;">
    <tr>
        <td><span class="rotulo">Produzido</span><span class="valor">{{ Formato::quantidade($lote->quantidade_produzida, $unidade) }}</span></td>
        <td><span class="rotulo">Expedido</span><span class="valor">{{ Formato::quantidade($resumo['quantidade_expedida'], $unidade) }}</span></td>
        <td class="{{ $saldo > 0 ? 'saldo' : '' }}"><span class="rotulo">Ainda na agroindústria</span><span class="valor">{{ Formato::quantidade($saldo, $unidade) }}</span></td>
        <td><span class="rotulo">Fornecedores</span><span class="valor">{{ $resumo['fornecedores_envolvidos'] }}</span></td>
        <td><span class="rotulo">Clientes</span><span class="valor">{{ $resumo['clientes_atendidos'] }}</span></td>
    </tr>
</table>

<h2><span class="num">2</span>Origem</h2>
<div class="apoio">Matérias-primas consumidas neste lote, com o lote do fornecedor, a procedência e a nota de compra.</div>
<table class="grade" style="margin-top: 4pt;">
    <thead>
        <tr>
            <th style="width: 17%;">Matéria-prima</th>
            <th style="width: 16%;">Lote de origem</th>
            <th style="width: 23%;">Fornecedor</th>
            <th style="width: 20%;">Procedência</th>
            <th style="width: 12%;">Recebimento</th>
            <th class="direita" style="width: 12%;">Quantidade</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($origens as $origem)
            <tr>
                <td>
                    {{ $origem['materia_prima']['nome'] }}
                    @if ($origem['principal'])<br><span class="principal">PRINCIPAL</span>@endif
                </td>
                <td class="codigo">{{ $origem['lote_mp'] }}</td>
                <td>
                    {{ $origem['fornecedor']['nome'] ?? 'Não informado' }}
                    @if (! empty($origem['fornecedor']['documento']))<br><span class="secundario">{{ $origem['fornecedor']['documento'] }}</span>@endif
                </td>
                <td>{{ $origem['procedencia'] }}</td>
                <td>
                    <span class="codigo">{{ $origem['recebimento_codigo'] }}</span><br>
                    {{ Formato::data($origem['data_recebimento']) ?: '—' }}
                    @if (! empty($origem['documento_fiscal']))<br><span class="secundario">{{ $origem['documento_fiscal'] }}</span>@endif
                    @if ($origem['data_validade_mp'])<br><span class="secundario">val. {{ Formato::data($origem['data_validade_mp']) }}</span>@endif
                </td>
                <td class="direita">{{ Formato::quantidade($origem['quantidade_utilizada'], $origem['materia_prima']['unidade_medida']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<h2><span class="num">3</span>Destino</h2>
<div class="apoio">Expedições registradas deste lote.</div>
@if (count($destinos) === 0)
    <div class="vazio" style="margin-top: 4pt;">Nenhuma expedição registrada. O lote inteiro ainda está na agroindústria.</div>
@else
    <table class="grade" style="margin-top: 4pt;">
        <thead>
            <tr>
                <th>Data</th>
                <th>Cliente</th>
                <th>CNPJ / CPF</th>
                <th>Município</th>
                <th>Nota fiscal</th>
                <th class="direita">Quantidade</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($destinos as $destino)
                <tr>
                    <td>{{ Formato::data($destino['data_expedicao']) }}</td>
                    <td>
                        {{ $destino['cliente']['nome'] ?? '—' }}
                        @if (! empty($destino['cliente']['contato']))<br><span class="secundario">{{ $destino['cliente']['contato'] }}</span>@endif
                    </td>
                    <td>{{ $destino['cliente']['documento'] ?? '—' }}</td>
                    <td>{{ $destino['cliente']['localidade'] ?? '—' }}</td>
                    <td>{{ $destino['documento_fiscal'] ?: '—' }}</td>
                    <td class="direita">{{ Formato::quantidade($destino['quantidade'], $unidade) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($resumo['outros_lotes_alcancados'] > 0)
    <p class="apoio" style="margin-top: 10pt;">
        As mesmas origens foram usadas em mais {{ $resumo['outros_lotes_alcancados'] }}
        {{ $resumo['outros_lotes_alcancados'] === 1 ? 'lote' : 'lotes' }} de produção. Num recall, consulte o
        rastreamento por matéria-prima para listar esses lotes e os clientes que os receberam.
    </p>
@endif

</body>
</html>
