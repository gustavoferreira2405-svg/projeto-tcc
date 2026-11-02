<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Etiquetas</title>
<style>
    @page { margin: 0; }

    * { box-sizing: border-box; }

    body {
        margin: 0;
        font-family: 'DejaVu Sans', sans-serif;
        color: #1b2a22;
    }

    .folha {
        position: relative;
        width: {{ $modelo['largura_mm'] }}mm;
        height: 0;
    }

    .folha--nova { page-break-before: always; }

    .contorno {
        position: absolute;
        width: {{ $modelo['etiqueta_largura_mm'] }}mm;
        height: {{ $modelo['etiqueta_altura_mm'] }}mm;
        border: 0.2mm dashed #7d8a83;
    }

    .qr {
        position: absolute;
        width: 25mm;
        height: 25mm;
    }

    .codigo {
        position: absolute;
        width: 28mm;
        font-size: 7pt;
        font-weight: bold;
        line-height: 1;
        text-align: center;
        white-space: nowrap;
    }

    .dados {
        position: absolute;
        width: {{ $texto['largura_mm'] }}mm;
        font-size: {{ $texto['texto_pt'] }}pt;
        line-height: 0.94;
        white-space: nowrap;
    }

    .tipo {
        font-size: 6pt;
        line-height: 0.94;
        color: #3f5148;
    }

    .nome {
        margin-top: 0.4mm;
        font-size: {{ $texto['nome_pt'] }}pt;
        font-weight: bold;
        line-height: 0.94;
    }

    .campo { margin-top: 0.7mm; }

    .rotulo {
        font-size: 5.5pt;
        color: #3f5148;
    }
</style>
</head>
<body>
@foreach ($folhas as $etiquetas)
<div class="folha{{ $loop->first ? '' : ' folha--nova' }}">
@if ($contorno)
@foreach ($grade as $lugar)
<div class="contorno" style="left: {{ $lugar['x_mm'] }}mm; top: {{ $lugar['y_mm'] }}mm;"></div>
@endforeach
@endif
@foreach ($etiquetas as $lugar)
@php($etiqueta = $lugar['etiqueta'])
<img class="qr" style="left: {{ $lugar['x_mm'] + 2.5 }}mm; top: {{ $lugar['y_mm'] + 3.6 }}mm;" src="{{ $etiqueta['qr'] }}" alt="">
<div class="codigo" style="left: {{ $lugar['x_mm'] + 1 }}mm; top: {{ $lugar['y_mm'] + 29.2 }}mm;">{{ $etiqueta['codigo'] }}</div>
<div class="dados" style="left: {{ $lugar['x_mm'] + 30 }}mm; top: {{ $lugar['y_mm'] + 2 }}mm;">
<div class="tipo">{{ $etiqueta['tipo'] }}</div>
<div class="nome">@foreach ($etiqueta['nome'] as $linha)@if (! $loop->first)<br>@endif{{ $linha }}@endforeach</div>
@foreach ($etiqueta['campos'] as $campo)
<div class="campo">@isset($campo['rotulo'])<span class="rotulo">{{ $campo['rotulo'] }}</span><br>@endisset @foreach ($campo['linhas'] as $linha)@if (! $loop->first)<br>@endif{{ $linha }}@endforeach</div>
@endforeach
</div>
@endforeach
</div>
@endforeach
</body>
</html>
