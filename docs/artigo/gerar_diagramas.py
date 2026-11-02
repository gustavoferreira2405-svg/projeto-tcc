import os
import shutil
import struct
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

PASTA = Path(__file__).parent
FONTES = PASTA / "diagramas"
FIGURAS = PASTA / "figuras"
LARGURA_PNG = 2000


def tamanho_png(caminho):
    with open(caminho, "rb") as arquivo:
        cabecalho = arquivo.read(24)
    return struct.unpack(">II", cabecalho[16:24])


def largura_e_altura(svg):
    texto = svg.read_text(encoding="utf-8")
    inicio = texto.index('viewBox="') + len('viewBox="')
    _, _, largura, altura = (float(v) for v in texto[inicio:texto.index('"', inicio)].split())
    return largura, altura


def gerar(navegador, svg):
    largura, altura = largura_e_altura(svg)
    escala = LARGURA_PNG / largura
    contexto = navegador.new_context(viewport={"width": int(largura), "height": int(altura)}, device_scale_factor=escala)
    pagina = contexto.new_page()
    pagina.set_content(
        "<html><body style='margin:0;background:#fff'>" + svg.read_text(encoding="utf-8") + "</body></html>"
    )
    destino = FIGURAS / (svg.stem + ".png")
    pagina.locator("svg").first.screenshot(path=str(destino))
    contexto.close()
    shutil.copyfile(svg, FIGURAS / svg.name)
    return destino


def main():
    FIGURAS.mkdir(exist_ok=True)
    nomes = sys.argv[1:]
    fontes = [FONTES / f"{n}.svg" for n in nomes] if nomes else sorted(FONTES.glob("*.svg"))
    with sync_playwright() as pw:
        navegador = pw.chromium.launch(channel=os.environ.get("NAVEGADOR", "chrome"))
        for svg in fontes:
            destino = gerar(navegador, svg)
            print(f"{destino.name}: {'x'.join(str(v) for v in tamanho_png(destino))} px")
        navegador.close()


if __name__ == "__main__":
    main()
