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
        padding-right: 62pt;
        border-top: 1px solid #d3dbd6;
        font-size: 7.2pt;
        color: #5c6b62;
    }
