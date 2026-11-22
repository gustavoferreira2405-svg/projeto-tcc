"""Capturas da apresentação da banca, com a base de demonstração de 22/11/2026.

As telas são as do sistema local apontado para o banco publicado: a API em PORTA_API
e as telas em FRONT, como no README, seção "Publicar na Vercel". O script entra
pela API com as contas de demonstração, preenche formulários sem salvar e sai das
contas no fim. Não grava registros nem sobrescreve as figuras do artigo ou as
capturas antigas: tudo vai para docs/apresentacao/capturas/.

As senhas não ficam no código: as do gerente e do funcionário vêm do backend/.env
(SEED_SENHA_*); a do administrador, de C:/dev/ferramentas/senha-administrador-nuvem.txt.

Uso, com a API e as telas no ar:
    python docs/apresentacao/capturar_apresentacao.py
"""
import base64
import json
import os
import re
import shutil
import sys
import tempfile
import urllib.request
from datetime import date
from pathlib import Path

os.environ.setdefault("FRONT", "http://127.0.0.1:5181")
os.environ.setdefault("PORTA_API", "8020")
os.environ.setdefault("PLAYWRIGHT_BROWSERS_PATH", r"C:\dev\ferramentas\ms-playwright")

AQUI = Path(__file__).resolve().parent
sys.path.insert(0, str(AQUI.parent / "artigo"))
sys.path.insert(0, str(AQUI.parent / "etiquetas-qrcode"))

import capturar_figuras as cf  # noqa: E402
from impressao_ponta_a_ponta import imagem_da_folha, pdf_pela_api  # noqa: E402
from leitura_ponta_a_ponta import Sessao, video  # noqa: E402
from playwright.sync_api import expect, sync_playwright  # noqa: E402

CAPTURAS = AQUI / "capturas"
SENHA_DO_ADMINISTRADOR = Path(r"C:\dev\ferramentas\senha-administrador-nuvem.txt")
HOJE = date.today().isoformat()

LOTE_DO_ROTEIRO = "PAC-20260912-001"
RECALL_DO_ROTEIRO = ("Acerola in natura", "AC-202609-457")
LOTE_CORRIGIDO = "PMA-20261118-001"

TELA_1440 = {"viewport": {"width": 1440, "height": 900}}
TELA_1280 = {"viewport": {"width": 1280, "height": 800}}
CELULAR_2X = {"viewport": {"width": 390, "height": 844}, "device_scale_factor": 2, "is_mobile": True, "has_touch": True}

ESTILO = """
*, *::before, *::after { caret-color: transparent !important; }
:focus, :focus-visible { outline: none !important; }
"""


def contexto(navegador, token, tela):
    """Como cf.novo_contexto, mas sem esconder os avisos: o estoque e o painel mostram os alertas."""
    novo = navegador.new_context(locale="pt-BR", timezone_id="America/Sao_Paulo", reduced_motion="reduce", **tela)
    novo.add_init_script(f"localStorage.setItem('agro.token', {json.dumps(token)})")
    novo.add_init_script(
        "document.addEventListener('DOMContentLoaded', () => { const s = document.createElement('style'); s.textContent = "
        + json.dumps(ESTILO) + "; document.head.appendChild(s); });"
    )
    return novo


def sem_dinheiro_alem_do_digitado(pagina):
    """No recebimento, o funcionário vê só o preço que ele mesmo digita e o total calculado dele."""
    texto = pagina.locator("body").inner_text()
    texto = re.sub(r"Preço pago por [^\n]*\(R\$\)", "", texto)
    texto = re.sub(r"Total desta entrada[^\n]*(\n[^\n]*R\$[^\n]*)?", "", texto)
    if "R$" in texto:
        raise RuntimeError("Apareceu valor em dinheiro para o funcionário no recebimento, além do que ele digitou.")


def entrar_como_administrador():
    texto = SENHA_DO_ADMINISTRADOR.read_text(encoding="utf-8")
    email = re.search(r"^E-mail: (\S+)", texto, re.M).group(1)
    senha = re.search(r"^Senha: (\S+)", texto, re.M).group(1)
    return cf.entrar(email, senha)


def registros_celular(navegador, token, pasta):
    """Mesmo enquadramento da figura 05 do artigo, com datas de hoje. Nada é salvo."""
    pagina = cf.novo_contexto(navegador, token, cf.CELULAR).new_page()
    paineis = []

    cf.abrir(pagina, "/recebimentos?novo=1")
    janela = pagina.get_by_role("dialog")
    cf.escolher(pagina, cf.combo(janela, "Matéria-prima"), "acerola")
    janela.get_by_label("Número do lote").fill("AC-202611-512")
    cf.escolher(pagina, cf.combo(janela, "Fornecedor"), "santa rita")
    janela.get_by_label("Procedência").fill("Fazenda Santa Rita - Barras/PI")
    janela.get_by_label("Nota fiscal").fill("NF-e 5520")
    janela.get_by_label("Quantidade recebida").fill("400")
    preco = janela.get_by_label(re.compile(r"^Preço pago por "))
    preco.click()
    preco.press_sequentially("3,10")
    janela.get_by_label("Data do recebimento").fill(HOJE)
    janela.get_by_label("Validade").fill("2026-12-14")
    cf.desfocar(pagina)
    cf.tela_alta(pagina)
    janela.locator(".painel__corpo").evaluate("e => { e.scrollTop = 0; }")
    pagina.wait_for_timeout(200)
    sem_dinheiro_alem_do_digitado(pagina)
    pagina.screenshot(path=str(pasta / "05-a.png"))
    paineis.append([pasta / "05-a.png"])
    cf.tela_normal(pagina)

    cf.abrir(pagina, "/lotes/novo")
    cf.escolher(pagina, cf.combo(pagina, "Produto"), "polpa de manga")
    pagina.get_by_label("Quantidade produzida").fill("93")
    pagina.get_by_label("Data de fabricação").fill(HOJE)
    cf.escolher(pagina, cf.combo(pagina, "Lote de matéria-prima recebido").first, "MA-202611")
    pagina.get_by_label("Quantidade utilizada").first.fill("150")
    cf.desfocar(pagina)
    cf.tela_alta(pagina, rolar_ate=pagina.locator("section.cartao").nth(1))
    cf.conferir_sem_dinheiro(pagina, "lote de produção")
    pagina.screenshot(path=str(pasta / "05-b.png"))
    paineis.append([pasta / "05-b.png"])
    cf.tela_normal(pagina)

    cf.abrir(pagina, "/expedicoes/nova")
    cf.escolher(pagina, cf.combo(pagina, "Cliente"), "frios")
    pagina.get_by_label("Data da expedição").fill(HOJE)
    pagina.get_by_label("Nota fiscal").fill("NF 012380")
    cf.desfocar(pagina)
    cf.tela_alta(pagina)
    lote = cf.combo(pagina, "Lote 1")
    lote.evaluate("e => e.focus({preventScroll: true})")
    lote.press("ArrowDown")
    expect(pagina.locator(".campo-busca__painel:visible [role=option]").first).to_be_visible(timeout=8000)
    pagina.evaluate("window.scrollTo(0, 0)")
    pagina.wait_for_timeout(500)
    expect(pagina.locator(".campo-busca__painel:visible [role=option]").first).to_be_visible()
    cf.conferir_sem_dinheiro(pagina, "expedição")
    pagina.screenshot(path=str(pasta / "05-c.png"))
    paineis.append([pasta / "05-c.png"])
    pagina.context.close()
    return cf.montar(navegador, paineis, pasta / "registros-celular.png", "linha", 3, pasta)


def folha_de_etiquetas(pw, token, pasta):
    """Os 7 recebimentos de fruta mais recentes, 3 cópias de cada: uma folha cheia, como a original."""
    recebimentos = cf.pedir("/api/recebimentos?per_page=25", token)["data"]
    fruta = [r for r in recebimentos if "natura" in r["materia_prima"]["nome"]]
    fruta.sort(key=lambda r: (r["data_recebimento"], r["codigo"]), reverse=True)
    escolhidos = fruta[:7]
    pdf = pasta / "folha-de-etiquetas.pdf"
    pdf.write_bytes(pdf_pela_api("/api/etiquetas/recebimentos", token, {
        "itens": [{"id": r["id"], "copias": 3} for r in escolhidos],
        "inicio": 1,
    }))
    imagem_da_folha(pw, pdf, CAPTURAS / "folha-de-etiquetas.png")
    return [r["codigo"] for r in escolhidos]


def leitura_certa_celular(pw, token):
    """A etiqueta do recebimento que vence primeiro, lida no registro do lote pelo celular."""
    empresa = cf.pedir("/api/auth/me", token)["data"]["empresa"]["id"]
    recebimento = cf.pedir(f"/api/recebimentos/opcoes?com_saldo=1&validos_em={HOJE}&limite=1", token)["data"][0]
    arquivo = video("recebimento-apresentacao", f"GPROD1:{empresa}:{recebimento['codigo']}")
    sessao = Sessao(pw, token, arquivo, "celular")
    try:
        sessao.ler("/lotes/novo")
        expect(sessao.pagina.locator('[data-linha="0"] input[role="combobox"]')).to_have_value(re.compile(re.escape(recebimento["codigo"])))
        sessao.pagina.wait_for_timeout(300)
        sessao.pagina.screenshot(path=str(CAPTURAS / "leitura-certa-celular.png"))
    finally:
        sessao.fechar()
    return recebimento["codigo"]


def relatorio_do_periodo(pw, token, pasta):
    """A primeira página do relatório de rastreabilidade do mês corrente, recortada no papel (A4 deitado)."""
    inicio = HOJE[:8] + "01"
    pedido = urllib.request.Request(
        f"{cf.API}/api/rastreabilidade/periodo/pdf?data_inicio={inicio}&data_fim={HOJE}",
        headers={"Authorization": f"Bearer {token}", "Accept": "application/pdf"},
    )
    pdf = pasta / "relatorio-do-periodo.pdf"
    with urllib.request.urlopen(pedido) as resposta:
        pdf.write_bytes(resposta.read())

    navegador = pw.chromium.launch(channel="chromium")
    pagina = navegador.new_page(viewport={"width": 2000, "height": 1450})
    pagina.goto(pdf.as_uri() + "#page=1&toolbar=0&view=Fit")
    pagina.wait_for_timeout(3000)
    tela = pagina.screenshot()
    recorte = navegador.new_page().evaluate(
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
            let esquerda = 0, direita = imagem.width - 1, topo = 0;
            while (!claro(esquerda, meioY)) esquerda++;
            while (!claro(direita, meioY)) direita--;
            const margem = esquerda + 4;
            while (!claro(margem, topo)) topo++;
            let base = topo;
            while (base + 1 < imagem.height && claro(margem, base + 1)) base++;
            return { x: esquerda, y: topo, width: direita - esquerda + 1, height: base - topo + 1, meioX };
        }""",
        base64.b64encode(tela).decode(),
    )
    recorte.pop("meioX")
    pagina.screenshot(path=str(CAPTURAS / "relatorio-rastreabilidade-periodo.png"), clip=recorte)
    navegador.close()
    return recorte


def pagina_inteira(navegador, token, caminho, destino, esperar):
    pagina = contexto(navegador, token, TELA_1440).new_page()
    cf.abrir(pagina, caminho)
    expect(pagina.locator(esperar).first).to_be_visible(timeout=20000)
    pagina.wait_for_load_state("networkidle")
    pagina.wait_for_timeout(1500)
    pagina.screenshot(path=str(CAPTURAS / destino), full_page=True)
    pagina.context.close()


def auditoria_correcao_de_lote(navegador, token):
    pagina = contexto(navegador, token, TELA_1280).new_page()
    cf.abrir(pagina, "/admin/auditoria")
    registro = pagina.locator("li.evento").filter(has_text=LOTE_CORRIGIDO).filter(has_text="Alterou").first
    expect(registro).to_be_visible(timeout=20000)
    registro.scroll_into_view_if_needed()
    pagina.wait_for_timeout(300)
    registro.screenshot(path=str(CAPTURAS / "auditoria-correcao-de-lote.png"))
    pagina.context.close()


def tela_visivel(navegador, token, tela, caminho, destino, esperar):
    pagina = contexto(navegador, token, tela).new_page()
    cf.abrir(pagina, caminho)
    expect(pagina.locator(esperar).first).to_be_visible(timeout=20000)
    pagina.wait_for_timeout(1000)
    pagina.screenshot(path=str(CAPTURAS / destino))
    pagina.context.close()


def main():
    env = cf.ler_env()
    CAPTURAS.mkdir(parents=True, exist_ok=True)
    cf.LOTE_RASTREADO = LOTE_DO_ROTEIRO
    cf.RECALL = RECALL_DO_ROTEIRO
    tokens = {}
    resumo = {}
    try:
        tokens["funcionario"] = cf.entrar("funcionario@polpadovale.com.br", env["SEED_SENHA_FUNCIONARIO"])
        tokens["gerente"] = cf.entrar("gerente@polpadovale.com.br", env["SEED_SENHA_GERENTE"])
        tokens["administrador"] = entrar_como_administrador()
        with tempfile.TemporaryDirectory() as temporaria, sync_playwright() as pw:
            pasta = Path(temporaria)
            cf.FIGURAS = pasta
            navegador = pw.chromium.launch(channel="chromium", args=["--lang=pt-BR"])

            shutil.copy(registros_celular(navegador, tokens["funcionario"], pasta), CAPTURAS / "registros-celular.png")
            shutil.copy(cf.figura_rastreabilidade(navegador, tokens["gerente"], pasta), CAPTURAS / "rastreabilidade.png")
            shutil.copy(cf.figura_niveis(navegador, [(n, tokens[n]) for n in ("funcionario", "gerente", "administrador")], pasta), CAPTURAS / "niveis.png")
            pagina_inteira(navegador, tokens["administrador"], "/estoque", "estoque-materia-prima.png", "table")
            pagina_inteira(navegador, tokens["administrador"], "/estoque?aba=produto", "estoque-produto-acabado.png", "table")
            pagina_inteira(navegador, tokens["administrador"], "/painel", "painel.png", ".cartao canvas")
            auditoria_correcao_de_lote(navegador, tokens["gerente"])
            tela_visivel(navegador, tokens["funcionario"], CELULAR_2X, "/ajuda", "central-funcionario-celular.png", "h1")
            tela_visivel(navegador, tokens["gerente"], TELA_1440, "/ajuda/registrar-lote", "guia-aberto-gerente-computador.png", "h1")
            navegador.close()

            resumo["etiquetas da folha"] = folha_de_etiquetas(pw, tokens["gerente"], pasta)
            resumo["recebimento lido no celular"] = leitura_certa_celular(pw, tokens["funcionario"])
            resumo["recorte do relatório do período"] = relatorio_do_periodo(pw, tokens["gerente"], pasta)
    finally:
        for nivel, token in tokens.items():
            try:
                cf.pedir("/api/auth/logout", token, dados={})
                resumo[f"saiu como {nivel}"] = True
            except Exception as erro:  # noqa: BLE001
                resumo[f"saiu como {nivel}"] = f"falhou: {type(erro).__name__}"
    for arquivo in sorted(CAPTURAS.glob("*.png")):
        largura, altura = cf.tamanho_png(arquivo)
        resumo[arquivo.name] = f"{largura} x {altura}"
    print(json.dumps(resumo, ensure_ascii=False, indent=1))


if __name__ == "__main__":
    main()
