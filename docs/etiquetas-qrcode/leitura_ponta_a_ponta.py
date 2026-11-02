import os
import re
import subprocess
import sys
import time
import urllib.request
from pathlib import Path

os.environ.setdefault("PLAYWRIGHT_BROWSERS_PATH", r"C:\dev\ferramentas\ms-playwright")

AQUI = Path(__file__).resolve().parent
sys.path.insert(0, str(AQUI.parent / "artigo"))

import capturar_figuras as cf  # noqa: E402
from playwright.sync_api import expect, sync_playwright  # noqa: E402

CAPTURAS = AQUI / "capturas"
QUADROS = Path(os.environ.get("QUADROS", r"C:\dev\ferramentas\previas\quadros"))
NFCE = "https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=43261014200166000187650010000000071234567890|2|1|1|3F2A9C0D"
CDNS = re.compile(r"https?://([a-z0-9-]+\.)*(jsdelivr\.net|unpkg\.com)/")
TELAS = {
    "computador": {"viewport": {"width": 1440, "height": 900}},
    "celular": {"viewport": {"width": 390, "height": 844}, "device_scale_factor": 2, "is_mobile": True, "has_touch": True},
}
RESULTADOS = []


def conferir(condicao, descricao):
    RESULTADOS.append((bool(condicao), descricao))
    print(("ok   " if condicao else "FALHA") + " " + descricao)


def esperar_a_tela():
    limite = time.time() + 90
    while True:
        try:
            urllib.request.urlopen(cf.FRONT, timeout=3)
            return
        except OSError:
            if time.time() > limite:
                raise SystemExit("O servidor das telas não respondeu.")
            time.sleep(1)


def video(nome, conteudo):
    QUADROS.mkdir(parents=True, exist_ok=True)
    destino = QUADROS / f"{nome}.mjpeg"
    subprocess.run([cf.PHP, str(AQUI / "quadros_da_camera.php"), conteudo, str(destino)], check=True)
    return destino


class Sessao:
    def __init__(self, pw, token, arquivo, tela="computador"):
        self.externos = []
        self.wasm = []
        self.navegador = pw.chromium.launch(args=[
            "--use-fake-ui-for-media-stream",
            "--use-fake-device-for-media-stream",
            f"--use-file-for-fake-video-capture={arquivo}",
        ])
        self.contexto = cf.novo_contexto(self.navegador, token, TELAS[tela])
        self.contexto.grant_permissions(["camera"], origin=cf.FRONT)
        self.contexto.route(CDNS, self.bloquear)
        self.pagina = self.contexto.new_page()
        self.pagina.on("response", self.anotar)

    def bloquear(self, rota):
        self.externos.append(rota.request.url)
        rota.abort()

    def anotar(self, resposta):
        if resposta.url.split("?")[0].endswith(".wasm"):
            self.wasm.append((resposta.url, resposta.status, resposta.headers.get("content-type", "")))

    def ler(self, caminho):
        cf.abrir(self.pagina, caminho)
        with self.pagina.expect_response(lambda r: "/api/etiquetas/leitura" in r.url, timeout=30000) as resposta:
            self.pagina.get_by_role("button", name="Ler etiqueta").click()
        return resposta.value

    def fechar(self):
        self.contexto.close()
        self.navegador.close()


def foco_em(pagina, seletor):
    return pagina.evaluate("s => document.activeElement === document.querySelector(s)", seletor)


def aviso_do_dialogo(pagina):
    aviso = pagina.get_by_role("dialog", name="Ler etiqueta").get_by_role("alert")
    aviso.wait_for(timeout=30000)
    return aviso.inner_text().strip()


def main():
    esperar_a_tela()
    CAPTURAS.mkdir(exist_ok=True)
    env = cf.ler_env()
    cf.copiar_banco(env)
    try:
        with cf.api_na_copia():
            token = cf.entrar(env.get("SEED_EMAIL_FUNCIONARIO", "funcionario@polpadovale.com.br"), env["SEED_SENHA_FUNCIONARIO"])
            empresa = cf.pedir("/api/auth/me", token)["data"]["empresa"]["id"]
            hoje = cf.pedir("/api/inicio", token)["data"]["hoje"]["data"]
            recebimento = cf.pedir(f"/api/recebimentos/opcoes?com_saldo=1&validos_em={hoje}&limite=1", token)["data"][0]
            lote = cf.pedir(f"/api/lotes/opcoes?com_saldo=1&validos_em={hoje}&limite=1", token)["data"][0]
            print(f"empresa {empresa}, hoje {hoje}, recebimento {recebimento['codigo']}, lote {lote['codigo_lote']}")

            videos = {
                "recebimento": video("recebimento", f"GPROD1:{empresa}:{recebimento['codigo']}"),
                "lote": video("lote", f"GPROD1:{empresa}:{lote['codigo_lote']}"),
                "outra-empresa": video("outra-empresa", f"GPROD1:{empresa + 1000}:{recebimento['codigo']}"),
                "nfce": video("nfce", NFCE),
            }

            with sync_playwright() as pw:
                sessao = Sessao(pw, token, videos["recebimento"])
                resposta = sessao.ler("/lotes/novo")
                corpo = resposta.json()
                conferir(resposta.status == 200 and corpo["tipo"] == "recebimento", "registro do lote: etiqueta do recebimento aceita")
                conferir("custo_unitario" not in corpo["registro"], "funcionário: a leitura não traz custo")
                campo = sessao.pagina.locator('[data-linha="0"] input[role="combobox"]')
                expect(campo).to_have_value(re.compile(re.escape(recebimento["codigo"])))
                conferir(True, "registro do lote: a primeira linha recebeu o recebimento lido")
                sessao.pagina.wait_for_timeout(300)
                conferir(foco_em(sessao.pagina, '[data-linha="0"] input[type="number"]'), "registro do lote: o foco foi para a quantidade")
                sessao.pagina.screenshot(path=str(CAPTURAS / "leitura-certa-computador.png"))
                conferir(not sessao.externos, "nenhum pedido ao jsdelivr ou ao unpkg: " + (", ".join(sessao.externos) or "nenhum"))
                conferir(
                    any(status == 200 and "application/wasm" in tipo and url.startswith(cf.FRONT) for url, status, tipo in sessao.wasm),
                    "o .wasm veio do próprio sistema, como application/wasm: " + "; ".join(f"{u} {s} {t}" for u, s, t in sessao.wasm),
                )
                sessao.fechar()

                sessao = Sessao(pw, token, videos["recebimento"], "celular")
                sessao.ler("/lotes/novo")
                expect(sessao.pagina.locator('[data-linha="0"] input[role="combobox"]')).to_have_value(re.compile(re.escape(recebimento["codigo"])))
                sessao.pagina.wait_for_timeout(300)
                conferir(foco_em(sessao.pagina, '[data-linha="0"] input[type="number"]'), "celular: a leitura preenche a linha e o foco vai para a quantidade")
                sessao.pagina.screenshot(path=str(CAPTURAS / "leitura-certa-celular.png"))
                sessao.fechar()

                sessao = Sessao(pw, token, videos["lote"])
                resposta = sessao.ler("/expedicoes/nova")
                conferir(resposta.status == 200 and resposta.json()["tipo"] == "lote", "expedição: etiqueta do lote aceita")
                linha = sessao.pagina.locator("[data-item]").first
                expect(linha.locator('input[role="combobox"]')).to_have_value(re.compile(re.escape(lote["codigo_lote"])))
                sessao.pagina.wait_for_timeout(300)
                conferir(sessao.pagina.evaluate("() => document.activeElement?.closest('.linha__quantidade') !== null"), "expedição: o lote entrou na linha e o foco foi para a quantidade")
                sessao.fechar()

                sessao = Sessao(pw, token, videos["lote"])
                resposta = sessao.ler("/lotes/novo")
                conferir(resposta.status == 422, "registro do lote: etiqueta de lote recusada pelo servidor")
                conferir(
                    aviso_do_dialogo(sessao.pagina) == "Esta é a etiqueta de um lote de produção. Aqui, leia a etiqueta do recebimento da matéria-prima.",
                    "registro do lote: motivo do tipo errado aparece no diálogo",
                )
                sessao.fechar()

                for nome, esperado in [
                    ("outra-empresa", "Etiqueta não encontrada nesta empresa."),
                    ("nfce", "Este QR Code não é uma etiqueta do sistema."),
                ]:
                    sessao = Sessao(pw, token, videos[nome])
                    cf.abrir(sessao.pagina, "/lotes/novo")
                    sessao.pagina.get_by_role("button", name="Ler etiqueta").click()
                    conferir(aviso_do_dialogo(sessao.pagina) == esperado, f"{nome}: \"{esperado}\"")
                    sessao.fechar()

                sessao = Sessao(pw, token, videos["lote"])
                resposta = sessao.ler("/rastreabilidade")
                sessao.pagina.wait_for_url(re.compile(r"modo=montante"), timeout=15000)
                conferir(lote["codigo_lote"] in sessao.pagina.url, "rastreabilidade: etiqueta do lote abre de onde veio e para onde foi")
                sessao.fechar()

                sessao = Sessao(pw, token, videos["recebimento"])
                resposta = sessao.ler("/rastreabilidade")
                sessao.pagina.wait_for_url(re.compile(r"modo=jusante"), timeout=15000)
                conferir("lote_mp=" in sessao.pagina.url, "rastreabilidade: etiqueta do recebimento abre o recall")
                sessao.fechar()

                for tela in TELAS:
                    sessao = Sessao(pw, token, videos["nfce"], tela)
                    cf.abrir(sessao.pagina, "/lotes/novo")
                    sessao.pagina.get_by_role("button", name="Ler etiqueta").click()
                    aviso_do_dialogo(sessao.pagina)
                    sessao.pagina.wait_for_timeout(800)
                    sessao.pagina.screenshot(path=str(CAPTURAS / f"leitura-{tela}.png"))
                    sessao.pagina.get_by_label("Ou digite o código").fill("ENT-2026")
                    sessao.pagina.get_by_role("button", name="Buscar").click()
                    sessao.pagina.wait_for_timeout(300)
                    sessao.pagina.screenshot(path=str(CAPTURAS / f"leitura-codigo-digitado-{tela}.png"))
                    sessao.fechar()
    finally:
        cf.apagar_copia(env)

    falhas = [descricao for passou, descricao in RESULTADOS if not passou]
    print(f"\n{len(RESULTADOS) - len(falhas)} de {len(RESULTADOS)} conferências passaram.")
    sys.exit(1 if falhas else 0)


if __name__ == "__main__":
    main()
