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
            <div class="titulo-doc__rotulo">{{ $rotulo }}</div>
            <div class="titulo-doc__codigo">{{ $titulo }}</div>
            @if (! empty($subtitulo))<div class="apoio">{{ $subtitulo }}</div>@endif
        </td>
    </tr>
</table>

<div class="regua"></div>
