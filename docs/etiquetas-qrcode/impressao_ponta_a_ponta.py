import base64
import datetime
import json
import math
import os
import re
import sys
import time
import urllib.request
import zlib
from pathlib import Path

os.environ.setdefault("PLAYWRIGHT_BROWSERS_PATH", r"C:\dev\ferramentas\ms-playwright")

AQUI = Path(__file__).resolve().parent
sys.path.insert(0, str(AQUI.parent / "artigo"))
sys.path.insert(0, str(AQUI))

import capturar_figuras as cf  # noqa: E402
from leitura_ponta_a_ponta import CAPTURAS, RESULTADOS, TELAS, conferir, esperar_a_tela  # noqa: E402
from playwright.sync_api import expect, sync_playwright  # noqa: E402

PDFS = Path(os.environ.get("PDFS", r"C:\dev\ferramentas\previas\pdfs"))
POR_FOLHA = 21


def plural(quantidade, singular, varios):
    return f"{quantidade} {singular if quantidade == 1 else varios}"


def paginas(pdf):
    return len(re.findall(rb"/Type\s*/Page[^s]", pdf))


def etiquetas_por_pagina(pdf):
    contagem = []
    for dicionario, dados in re.findall(rb"<<((?:(?!>>\s*stream).)*?)>>\s*stream\r?\n(.*?)\r?\nendstream", pdf, re.S):
        if re.search(rb"/Subtype\s*/Image", dicionario):
            continue
        conteudo = zlib.decompress(dados) if b"FlateDecode" in dicionario else dados
        if b" Do" in conteudo:
            contagem.append(len(re.findall(rb"/[A-Za-z]+\d*\s+Do\b", conteudo)))
    return contagem


def esperado_por_pagina(copias, inicio):
    contagem, livres, restantes = [], POR_FOLHA - inicio + 1, copias
    while restantes:
        contagem.append(min(livres, restantes))
        restantes -= contagem[-1]
        livres = POR_FOLHA
    return contagem


def imprimir(pagina, codigo, copias, inicio, captura=None):
    dialogo = pagina.get_by_role("dialog", name="Imprimir etiquetas")
    expect(dialogo.locator(".folha__etiqueta").first).to_be_visible(timeout=15000)
    dialogo.get_by_label(f"Cópias de {codigo}").fill(str(copias))
    dialogo.locator(".folha__etiqueta").nth(inicio - 1).click()
    folhas = math.ceil((inicio - 1 + copias) / POR_FOLHA)
    resumo = f"{plural(copias, 'etiqueta', 'etiquetas')} em {plural(folhas, 'folha', 'folhas')}, começando na etiqueta {inicio}"
    expect(dialogo.locator(".resumo")).to_contain_text(resumo)
    conferir(True, f"diálogo de {codigo}: \"{resumo}\"")
    if captura:
        dialogo.locator(".resumo").scroll_into_view_if_needed()
        pagina.wait_for_timeout(300)
        pagina.screenshot(path=str(CAPTURAS / captura))
    with pagina.expect_download(timeout=90000) as baixado:
        dialogo.get_by_role("button", name="Gerar PDF").click()
    destino = PDFS / baixado.value.suggested_filename
    baixado.value.save_as(destino)
    return destino.read_bytes(), folhas


def conferir_pdf(pdf, copias, inicio, folhas, descricao):
    contagem = etiquetas_por_pagina(pdf)
    esperado = esperado_por_pagina(copias, inicio)
    conferir(
        paginas(pdf) == folhas == len(esperado) and contagem == esperado,
        f"{descricao}: {paginas(pdf)} páginas, etiquetas por página {contagem} (esperado {esperado})",
    )


def escolher(pagina, campo, texto):
    campo.click()
    campo.fill("")
    campo.type(texto, delay=30)
    opcao = pagina.locator(".campo-busca__painel:visible [role=option]").first
    expect(opcao).to_contain_text(re.compile(re.escape(texto), re.IGNORECASE), timeout=30000)
    campo.press("ArrowDown")
    campo.press("Enter")
    pagina.wait_for_timeout(300)


def registrar_recebimento(pagina, tela, hoje):
    cf.abrir(pagina, "/recebimentos?novo=1")
    janela = pagina.get_by_role("dialog")
    escolher(pagina, cf.combo(janela, "Matéria-prima"), "manga")
    janela.get_by_label("Número do lote").fill(f"MA-{tela[:3].upper()}-{int(time.time()) % 100000}")
    escolher(pagina, cf.combo(janela, "Fornecedor"), "santa rita")
    janela.get_by_label("Procedência").fill("Fazenda Santa Rita - Barras/PI")
    janela.get_by_label("Quantidade recebida").fill("120")
    preco = janela.get_by_label("Preço pago por unidade (R$)")
    preco.click()
    preco.press_sequentially("3,10")
    janela.get_by_label("Data do recebimento").fill(hoje.isoformat())
    janela.get_by_label("Validade").fill((hoje + datetime.timedelta(days=20)).isoformat())
    janela.get_by_role("button", name="Salvar").click()
    salvo = pagina.get_by_role("dialog", name="Recebimento salvo")
    expect(salvo).to_be_visible(timeout=15000)
    return salvo, salvo.locator(".numero").inner_text().strip()


def pdf_pela_api(caminho, token, corpo):
    pedido = urllib.request.Request(
        cf.API + caminho,
        data=json.dumps(corpo).encode(),
        headers={"Authorization": f"Bearer {token}", "Content-Type": "application/json", "Accept": "application/pdf"},
    )
    with urllib.request.urlopen(pedido) as resposta:
        return resposta.read()


def imagem_da_folha(pw, pdf, destino):
    navegador = pw.chromium.launch(channel="chromium")
    pagina = navegador.new_page(viewport={"width": 1400, "height": 2000})
    pagina.goto(pdf.as_uri() + "#toolbar=0&view=Fit")
    pagina.wait_for_timeout(3000)
    tela = pagina.screenshot()
    analise = navegador.new_page()
    recorte = analise.evaluate(
        """async (png) => {
            const imagem = new Image();
            imagem.src = 'data:image/png;base64,' + png;
            await imagem.decode();
            const quadro = document.createElement('canvas');
            quadro.width = imagem.width;
            quadro.height = imagem.height;
            const g = quadro.getContext('2d');
            g.drawImage(imagem, 0, 0);
            const claro = (x, y) => g.getImageData(x, y, 1, 1).data.slice(0, 3).every((c) => c > 200);
            const meioX = Math.floor(imagem.width / 2);
            const meioY = Math.floor(imagem.height / 2);
            let esquerda = 0, direita = imagem.width - 1, topo = 0, base = imagem.height - 1;
            while (!claro(esquerda, meioY)) esquerda++;
            while (!claro(direita, meioY)) direita--;
            while (!claro(meioX, topo)) topo++;
            while (!claro(meioX, base)) base--;
            return { x: esquerda, y: topo, width: direita - esquerda + 1, height: base - topo + 1 };
        }""",
        base64.b64encode(tela).decode(),
    )
    pagina.screenshot(path=str(destino), clip=recorte)
    navegador.close()
    return recorte


def main():
    esperar_a_tela()
    CAPTURAS.mkdir(exist_ok=True)
    PDFS.mkdir(parents=True, exist_ok=True)
    env = cf.ler_env()
    cf.copiar_banco(env)
    try:
        with cf.api_na_copia():
            token = cf.entrar(env.get("SEED_EMAIL_FUNCIONARIO", "funcionario@polpadovale.com.br"), env["SEED_SENHA_FUNCIONARIO"])
            hoje = datetime.date.fromisoformat(cf.pedir("/api/inicio", token)["data"]["hoje"]["data"])
            lote = cf.pedir("/api/lotes/opcoes?limite=1", token)["data"][0]
            recebimentos = cf.pedir("/api/recebimentos/opcoes?limite=7", token)["data"]

            with sync_playwright() as pw:
                navegador = pw.chromium.launch()
                for tela in TELAS:
                    contexto = cf.novo_contexto(navegador, token, TELAS[tela])
                    pagina = contexto.new_page()
                    salvo, codigo = registrar_recebimento(pagina, tela, hoje)
                    conferir(
                        re.fullmatch(rf"ENT-{hoje:%Y%m%d}-\d{{3}}", codigo) is not None,
                        f"{tela}: recebimento salvo com o código {codigo}",
                    )
                    pagina.wait_for_timeout(300)
                    pagina.screenshot(path=str(CAPTURAS / f"recebimento-salvo-{tela}.png"))
                    salvo.get_by_role("button", name="Imprimir etiqueta").click()
                    pdf, folhas = imprimir(pagina, codigo, 30, 15, f"impressao-{tela}.png")
                    conferir_pdf(pdf, 30, 15, folhas, f"{tela}: PDF de 30 cópias começando na etiqueta 15")
                    conferir(len(re.findall(rb"/Subtype\s*/Image", pdf)) == 1, f"{tela}: um QR Code só no PDF, repetido nas cópias")
                    contexto.close()

                contexto = cf.novo_contexto(navegador, token, TELAS["computador"])
                pagina = contexto.new_page()
                cf.abrir(pagina, f"/lotes/{lote['id']}")
                pagina.get_by_role("button", name="Imprimir etiquetas").click()
                pdf, folhas = imprimir(pagina, lote["codigo_lote"], 2, 21)
                conferir_pdf(pdf, 2, 21, folhas, f"ficha do lote {lote['codigo_lote']}: 2 cópias começando na etiqueta 21")
                contexto.close()
                navegador.close()

                folha = PDFS / "folha-de-recebimentos.pdf"
                folha.write_bytes(pdf_pela_api("/api/etiquetas/recebimentos", token, {
                    "itens": [{"id": recebimento["id"], "copias": 3} for recebimento in recebimentos],
                    "inicio": 1,
                }))
                conferir_pdf(folha.read_bytes(), 3 * len(recebimentos), 1, 1, f"folha com {len(recebimentos)} recebimentos, 3 cópias de cada")
                recorte = imagem_da_folha(pw, folha, CAPTURAS / "folha-de-etiquetas.png")
                conferir(abs(recorte["width"] / recorte["height"] - 210 / 297) < 0.01, f"imagem da folha recortada no A4: {recorte}")
    finally:
        cf.apagar_copia(env)

    falhas = [descricao for passou, descricao in RESULTADOS if not passou]
    print(f"\n{len(RESULTADOS) - len(falhas)} de {len(RESULTADOS)} conferências passaram.")
    sys.exit(1 if falhas else 0)


if __name__ == "__main__":
    main()
