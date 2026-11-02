from pathlib import Path

DESTINO = Path(__file__).resolve().parent

TABELAS = {
    "fornecedores": (15, 20, False, ["PK id", "nome", "documento"]),
    "materias_primas": (272, 20, False, ["PK id", "nome", "unidade_medida", "estoque_minimo"]),
    "produtos": (528, 20, False, ["PK id", "nome", "unidade_medida"]),
    "clientes": (785, 20, False, ["PK id", "nome", "documento", "ativo"]),
    "recebimentos": (15, 210, True, ["PK id", "FK materia_prima_id", "FK fornecedor_id", "FK user_id", "codigo", "numero_lote", "quantidade_recebida", "custo_unitario", "data_recebimento", "data_validade"]),
    "lote_materias_primas": (272, 210, False, ["PK id", "FK lote_id", "FK recebimento_id", "FK materia_prima_id", "quantidade_utilizada", "custo_unitario", "principal"]),
    "lotes": (528, 210, True, ["PK id", "FK produto_id", "FK user_id", "codigo_lote", "quantidade_produzida", "data_fabricacao", "data_validade"]),
    "expedicoes": (785, 210, True, ["PK id", "FK cliente_id", "FK user_id", "data_expedicao", "documento_fiscal"]),
    "empresas": (15, 520, False, ["PK id", "razao_social", "cnpj"]),
    "users": (272, 520, False, ["PK id", "FK empresa_id", "role", "ativo"]),
    "audit_logs": (528, 520, False, ["PK id", "FK user_id", "acao", "entidade", "dados_anteriores", "dados_novos"]),
    "expedicao_itens": (785, 520, False, ["PK id", "FK expedicao_id", "FK lote_id", "quantidade"]),
}

LIGACOES = [
    ("M115 122V210", "zero-um", "zero-muitos"),
    ("M372 142V210", "um", "zero-muitos"),
    ("M272 100H244V250H215", "um", "zero-muitos"),
    ("M215 330H272", "um", "zero-muitos"),
    ("M528 300H472", "um", "um-muitos"),
    ("M628 122V210", "um", "zero-muitos"),
    ("M885 142V210", "um", "zero-muitos"),
    ("M885 352V520", "um", "um-muitos"),
    ("M728 360H757V580H785", "um", "zero-muitos"),
    ("M215 570H272", "um", "um-muitos"),
    ("M472 580H528", "zero-um", "zero-muitos"),
]

LIGACOES_DE_USUARIO = [
    ("M300 520V488H115V452", "um", "zero-muitos"),
    ("M420 520V488H600V392", "um", "zero-muitos"),
    ("M455 520V504H930V352", "um", "zero-muitos"),
]

MARCADORES = """    <marker id="um" viewBox="0 0 22 18" refX="22" refY="9" markerWidth="22" markerHeight="18" markerUnits="userSpaceOnUse" orient="auto-start-reverse">
      <path d="M9 2V16M14 2V16" stroke="#404040" stroke-width="1.8" fill="none"/>
    </marker>
    <marker id="zero-um" viewBox="0 0 22 18" refX="22" refY="9" markerWidth="22" markerHeight="18" markerUnits="userSpaceOnUse" orient="auto-start-reverse">
      <circle cx="7" cy="9" r="4.5" fill="#FFFFFF" stroke="#404040" stroke-width="1.8"/>
      <path d="M16 2V16" stroke="#404040" stroke-width="1.8" fill="none"/>
    </marker>
    <marker id="um-muitos" viewBox="0 0 22 18" refX="22" refY="9" markerWidth="22" markerHeight="18" markerUnits="userSpaceOnUse" orient="auto-start-reverse">
      <path d="M10 9L22 2M10 9L22 16M10 9H22M5 2V16" stroke="#404040" stroke-width="1.8" fill="none"/>
    </marker>
    <marker id="zero-muitos" viewBox="0 0 22 18" refX="22" refY="9" markerWidth="22" markerHeight="18" markerUnits="userSpaceOnUse" orient="auto-start-reverse">
      <path d="M11 9L22 2M11 9L22 16M11 9H22" stroke="#404040" stroke-width="1.8" fill="none"/>
      <circle cx="5.5" cy="9" r="4.5" fill="#FFFFFF" stroke="#404040" stroke-width="1.8"/>
    </marker>"""


def tabela(nome, x, y, registro, atributos):
    altura = 32 + 20 * len(atributos) + 12
    preenchimento, borda, largura_borda, cor_nome, cabecalho = (
        ("#EAF3EC", "#1F6B3B", 3, "#123F24", "#D7EADC") if registro else ("#FFFFFF", "#6B6B6B", 2, "#222222", "#EDEDED")
    )
    partes = [
        f'  <g>',
        f'    <rect x="{x}" y="{y}" width="200" height="{altura}" rx="6" fill="{preenchimento}" stroke="{borda}" stroke-width="{largura_borda}"/>',
        f'    <path d="M{x + 1.5} {y + 32}H{x + 198.5}" stroke="{borda}" stroke-width="1.5"/>',
        f'    <path d="M{x + 1.5} {y + 1.5}H{x + 198.5}V{y + 32}H{x + 1.5}Z" fill="{cabecalho}" stroke="none"/>',
        f'    <text x="{x + 12}" y="{y + 22}" font-size="16" font-weight="bold" fill="{cor_nome}">{nome}</text>',
    ]
    for i, atributo in enumerate(atributos):
        linha = y + 52 + 20 * i
        if atributo[:3] in ("PK ", "FK "):
            partes.append(f'    <text x="{x + 12}" y="{linha}" font-size="12" font-weight="bold" fill="#404040">{atributo[:2]}</text>')
            atributo = atributo[3:]
        partes.append(f'    <text x="{x + 44}" y="{linha}" font-size="15" fill="#222222">{atributo}</text>')
    partes.append("  </g>")
    return "\n".join(partes)


def ligacao(caminho, inicio, fim, ponte=False):
    linhas = []
    if ponte:
        linhas.append(f'    <path d="{caminho}" stroke="#FFFFFF" stroke-width="9" fill="none"/>')
    linhas.append(f'    <path d="{caminho}" stroke="#404040" stroke-width="1.8" fill="none" marker-start="url(#{inicio})" marker-end="url(#{fim})"/>')
    return "\n".join(linhas)


def legenda(y):
    itens = [("um", "um e somente um"), ("zero-um", "zero ou um"), ("um-muitos", "um ou muitos"), ("zero-muitos", "zero ou muitos")]
    partes = []
    for i, (marcador, texto) in enumerate(itens):
        x = 15 + 245 * i
        partes.append(f'  <path d="M{x} {y}H{x + 50}" stroke="#404040" stroke-width="1.8" fill="none" marker-end="url(#{marcador})"/>')
        partes.append(f'  <text x="{x + 62}" y="{y + 5}" font-size="15" fill="#222222">{texto}</text>')
    return "\n".join(partes)


def gerar(nome_arquivo, completo):
    altura = 862
    corpo = [
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 {altura}" width="1000" height="{altura}" font-family="Arial, Helvetica, sans-serif">',
        "  <defs>",
        MARCADORES,
        "  </defs>",
        f'  <rect width="1000" height="{altura}" fill="#FFFFFF"/>',
        "  <g>",
    ]
    corpo += [ligacao(*l) for l in LIGACOES]
    if completo:
        corpo += [ligacao(c, i, f, ponte=(c.startswith("M455"))) for c, i, f in LIGACOES_DE_USUARIO]
    corpo.append("  </g>")
    corpo += [tabela(nome, *dados) for nome, dados in TABELAS.items()]
    notas = [
        "Os cadastros e os registros pertencem a uma empresa: todas as tabelas têm empresa_id, exceto",
        "lote_materias_primas e expedicao_itens, que herdam a empresa do lote e da expedição.",
    ]
    if completo:
        notas.append("Recebimentos, lotes e expedições apontam para users (user_id), que guarda quem registrou.")
    else:
        notas.append("Recebimentos, lotes e expedições também apontam para users (user_id, quem registrou).")
    notas.append("Em verde, as tabelas dos três registros operacionais.")
    for i, nota in enumerate(notas):
        corpo.append(f'  <text x="15" y="{732 + 22 * i}" font-size="15" fill="#222222">{nota}</text>')
    corpo.append(legenda(832))
    corpo.append("</svg>")
    (DESTINO / nome_arquivo).write_bytes(("\n".join(corpo) + "\n").encode("utf-8"))


gerar("04-modelo-de-dados.svg", completo=False)
gerar("04b-modelo-de-dados-completo.svg", completo=True)
