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
    @page { margin: 16mm 14mm 20mm 14mm; }

    * { box-sizing: border-box; }

    body {
        margin: 0;
        font-family: 'DejaVu Sans', sans-serif;
        font-size: 8.6pt;
        line-height: 1.4;
        color: #1b2a22;
    }

    table { width: 100%; border-collapse: collapse; }

    .cabecalho td { vertical-align: top; padding: 0; }

    .empresa__nome {
        font-size: 12pt;
        font-weight: bold;
        color: #123f24;
    }

    .empresa__linha { color: #3f5148; }

    .titulo-doc {
        text-align: right;
        width: 34%;
    }

    .titulo-doc__rotulo {
        font-size: 7.5pt;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #5c6b62;
    }

    .titulo-doc__codigo {
        font-size: 14pt;
        font-weight: bold;
        color: #123f24;
    }

    .regua {
        height: 0;
        border-top: 2px solid #1f6b3b;
        margin: 8pt 0 10pt;
    }

    h2 {
        margin: 12pt 0 5pt;
        font-size: 10pt;
        color: #123f24;
    }

    h2 .num {
        display: inline-block;
        width: 14pt;
        color: #2e8b4f;
    }

    .apoio { color: #5c6b62; font-size: 7.8pt; }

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

    .grade th {
        padding: 4pt 5pt;
        text-align: left;
        font-size: 7.2pt;
        font-weight: bold;
        color: #3f5148;
        background: #eef2ef;
        border-bottom: 1px solid #d3dbd6;
    }

    .grade td {
        padding: 4pt 5pt;
        border-bottom: 1px solid #eef2ef;
        vertical-align: top;
    }

    .grade .direita { text-align: right; white-space: nowrap; }

    .grade .codigo { white-space: nowrap; }

    .grade .secundario { color: #5c6b62; font-size: 7.4pt; }

    .principal {
        font-size: 6.8pt;
        font-weight: bold;
        color: #1f6b3b;
    }

    .vazio {
        padding: 8pt;
        border: 1px dashed #d3dbd6;
        color: #3f5148;
    }

    .totais td {
        padding: 5pt 6pt;
        border: 1px solid #d3dbd6;
        text-align: center;
    }

    .totais .rotulo { display: block; font-size: 7pt; color: #5c6b62; }

    .totais .valor { font-size: 10pt; font-weight: bold; color: #123f24; }

    .totais .saldo { background: #fef3e2; }

    .rodape {
        position: fixed;
        bottom: -12mm;
        left: 0;
        right: 0;
        padding-top: 4pt;
        border-top: 1px solid #d3dbd6;
        font-size: 7.2pt;
        color: #5c6b62;
    }
</style>
</head>
<body>

<div class="rodape">
    Emitido em {{ $emitido_em->format('d/m/Y \à\s H:i') }} por {{ $emissor }}.
    Gerado a partir dos registros de recebimento, produção e expedição; nenhum dado foi digitado neste documento.
</div>

<table class="cabecalho">
    <tr>
        <td>
            <div class="empresa__nome">{{ $empresa->razao_social }}</div>
            <div class="empresa__linha">
                @if ($empresa->nome_fantasia){{ $empresa->nome_fantasia }} · @endif
                CNPJ {{ $empresa->cnpjFormatado() }}
                @if ($empresa->inscricao_estadual) · IE {{ $empresa->inscricao_estadual }}@endif
                @if ($empresa->registroFormatado()) · {{ $empresa->registroFormatado() }}@endif
            </div>
            <div class="empresa__linha">{{ $empresa->enderecoFormatado() }}</div>
            @if ($empresa->telefone || $empresa->email)
                <div class="empresa__linha">
                    {{ collect([$empresa->telefone, $empresa->email])->filter()->implode(' · ') }}
                </div>
            @endif
            @if ($empresa->responsavel_tecnico)
                <div class="empresa__linha">
                    Responsável técnico: {{ $empresa->responsavel_tecnico }}@if ($empresa->responsavel_registro), {{ $empresa->responsavel_registro }}@endif
                </div>
            @endif
        </td>
        <td class="titulo-doc">
            <div class="titulo-doc__rotulo">Relatório de rastreabilidade</div>
            <div class="titulo-doc__codigo">{{ $lote->codigo_lote }}</div>
            <div class="apoio">{{ $lote->produto->nome }}</div>
        </td>
    </tr>
</table>

<div class="regua"></div>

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
<div class="apoio">Matérias-primas consumidas neste lote, com o lote do fornecedor e a procedência.</div>
<table class="grade" style="margin-top: 4pt;">
    <thead>
        <tr>
            <th style="width: 17%;">Matéria-prima</th>
            <th style="width: 16%;">Lote de origem</th>
            <th style="width: 23%;">Fornecedor</th>
            <th style="width: 20%;">Procedência</th>
            <th style="width: 12%;">Recebido em</th>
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
                    {{ Formato::data($origem['data_recebimento']) ?: '—' }}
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
