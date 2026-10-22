import json
import os
import re
import struct
import subprocess
import sys
import tempfile
import time
import urllib.error
import urllib.request
from contextlib import contextmanager
from html import escape
from pathlib import Path
from urllib.parse import quote, urlparse

from playwright.sync_api import expect, sync_playwright

PASTA = Path(__file__).resolve().parent
PROJETO = PASTA.parents[1]
BACKEND = PROJETO / "backend"
FIGURAS = PASTA / "figuras"
XML_NFE = PROJETO / "backup" / "nfe-exemplo-demonstracao.xml"

PHP = os.environ.get("PHP", r"C:\dev\php84\php.exe")
PG_BIN = Path(os.environ.get("PG_BIN", r"C:\Program Files\PostgreSQL\17\bin"))
FRONT = os.environ.get("FRONT", "http://localhost:5173")
PORTA_API = int(os.environ.get("PORTA_API", "8001"))
API = f"http://127.0.0.1:{PORTA_API}"
BANCO_COPIA = "agroindustria_tcc_figuras"

COMPUTADOR = {"viewport": {"width": 1280, "height": 800}, "device_scale_factor": 2}
CELULAR = {"viewport": {"width": 390, "height": 844}, "device_scale_factor": 3, "is_mobile": True, "has_touch": True}
ALTURA_PAINEL_CELULAR = 1266
LARGURA_IMPRESSA_MM = 160

LOTE_RASTREADO = "PAC-20260617-001"
RECALL = ("Manga Tommy in natura", "MA-202606-672")

ESTILO_DE_CAPTURA = """
*, *::before, *::after { caret-color: transparent !important; }
:focus, :focus-visible { outline: none !important; }
.avisos { display: none !important; }
"""


def ler_env():
    valores = {}
    for linha in (BACKEND / ".env").read_text(encoding="utf-8").splitlines():
        achado = re.match(r"^([A-Z0-9_]+)=(.*)$", linha.strip())
        if achado:
            valores[achado.group(1)] = achado.group(2).strip().strip('"')
    return valores


def ambiente_do_banco(env):
    return {**os.environ, "PGPASSWORD": env.get("DB_PASSWORD", "")}


def psql(env, banco, comando):
    subprocess.run(
        [str(PG_BIN / "psql.exe"), "-h", env.get("DB_HOST", "127.0.0.1"), "-p", env.get("DB_PORT", "5432"), "-U", env.get("DB_USERNAME", "postgres"), "-d", banco, "-q", "-c", comando],
        env=ambiente_do_banco(env), check=True, capture_output=True,
    )


def copiar_banco(env):
    conexao = ["-h", env.get("DB_HOST", "127.0.0.1"), "-p", env.get("DB_PORT", "5432"), "-U", env.get("DB_USERNAME", "postgres")]
    psql(env, "postgres", f"drop database if exists {BANCO_COPIA}")
    psql(env, "postgres", f"create database {BANCO_COPIA}")
    despejo = subprocess.Popen([str(PG_BIN / "pg_dump.exe"), *conexao, env["DB_DATABASE"]], stdout=subprocess.PIPE, env=ambiente_do_banco(env))
    subprocess.run([str(PG_BIN / "psql.exe"), *conexao, "-d", BANCO_COPIA, "-q", "-o", os.devnull], stdin=despejo.stdout, env=ambiente_do_banco(env), check=True, capture_output=True)
    despejo.wait()


def apagar_copia(env):
    psql(env, "postgres", f"drop database if exists {BANCO_COPIA}")


@contextmanager
def api_na_copia():
    roteador = BACKEND / "vendor" / "laravel" / "framework" / "src" / "Illuminate" / "Foundation" / "resources" / "server.php"
    processo = subprocess.Popen(
        [PHP, "-S", f"127.0.0.1:{PORTA_API}", str(roteador)],
        cwd=BACKEND / "public", env={**os.environ, "DB_DATABASE": BANCO_COPIA, "APP_DEBUG": "false"},
        stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
    )
    try:
        limite = time.time() + 30
        while True:
            try:
                urllib.request.urlopen(API + "/api/auth/me", timeout=2)
            except urllib.error.HTTPError:
                break
            except OSError:
                if time.time() > limite:
                    raise RuntimeError("A API da cópia não respondeu.")
                time.sleep(0.5)
        yield
    finally:
        processo.terminate()
        processo.wait()


def pedir(caminho, token=None, dados=None):
    cabecalhos = {"Accept": "application/json", "Content-Type": "application/json"}
    if token:
        cabecalhos["Authorization"] = f"Bearer {token}"
    corpo = json.dumps(dados).encode() if dados is not None else None
    with urllib.request.urlopen(urllib.request.Request(API + caminho, data=corpo, headers=cabecalhos)) as resposta:
        return json.loads(resposta.read())


def entrar(email, senha):
    return pedir("/api/auth/login", dados={"email": email, "password": senha})["token"]


def token_do_administrador(env):
    if env.get("SEED_SENHA_ADMINISTRADOR"):
        return entrar(env.get("SEED_EMAIL_ADMINISTRADOR", "administrador@polpadovale.com.br"), env["SEED_SENHA_ADMINISTRADOR"])
    codigo = "echo App\\Models\\User::withoutGlobalScopes()->where('role', 'administrador')->where('ativo', true)->orderBy('id')->first()->createToken('figuras')->plainTextToken;"
    saida = subprocess.run([PHP, "artisan", "tinker", "--execute", codigo], cwd=BACKEND, env={**os.environ, "DB_DATABASE": BANCO_COPIA}, capture_output=True, text=True, check=True)
    return saida.stdout.strip().splitlines()[-1].strip()


def tamanho_png(caminho):
    with open(caminho, "rb") as arquivo:
        return struct.unpack(">II", arquivo.read(24)[16:24])


def novo_contexto(navegador, token, tela):
    contexto = navegador.new_context(locale="pt-BR", timezone_id="America/Sao_Paulo", reduced_motion="reduce", **tela)
    contexto.add_init_script(f"localStorage.setItem('agro.token', {json.dumps(token)})")
    contexto.add_init_script(
        "document.addEventListener('DOMContentLoaded', () => { const s = document.createElement('style'); s.textContent = "
        + json.dumps(ESTILO_DE_CAPTURA) + "; document.head.appendChild(s); });"
    )
    contexto.route(lambda url: urlparse(url).path.startswith("/api/"), lambda rota: rota.continue_(url=rota.request.url.replace(FRONT, API)))
    return contexto


def abrir(pagina, caminho):
    pagina.goto(FRONT + caminho)
    pagina.wait_for_load_state("networkidle")
    pagina.evaluate("document.fonts.ready")


def combo(escopo, nome):
    return escopo.get_by_role("combobox", name=re.compile("^" + re.escape(nome) + r"( \(obrigatório\))?$"))


def escolher(pagina, campo, texto):
    campo.click()
    campo.fill("")
    campo.type(texto, delay=30)
    expect(pagina.locator(".campo-busca__painel:visible [role=option]").first).to_contain_text(re.compile(re.escape(texto), re.IGNORECASE), timeout=8000)
    campo.press("ArrowDown")
    campo.press("Enter")
    pagina.wait_for_timeout(300)


def desfocar(pagina):
    pagina.evaluate("document.activeElement && document.activeElement.blur()")
    pagina.wait_for_timeout(200)


def caixa(localizador):
    return localizador.evaluate("e => { const b = e.getBoundingClientRect(); return {x: b.left + scrollX, y: b.top + scrollY, w: b.width, h: b.height}; }")


def recortar(pagina, faixas, pasta, nome, margem=16):
    pagina.evaluate("window.scrollTo(0, 0)")
    pagina.wait_for_timeout(200)
    conteudo = caixa(pagina.locator(".conteudo__pagina").first)
    x = max(conteudo["x"] - margem, 0)
    largura = conteudo["w"] + 2 * margem
    arquivos = []
    for i, (inicio, fim) in enumerate(faixas):
        topo = caixa(inicio)["y"] - 12
        base = caixa(fim)
        destino = pasta / f"{nome}-{i}.png"
        pagina.screenshot(path=str(destino), full_page=True, clip={"x": x, "y": topo, "width": largura, "height": base["y"] + base["h"] + 2 - topo})
        arquivos.append(destino)
    return arquivos


def tela_alta(pagina, rolar_ate=None):
    pagina.set_viewport_size({"width": CELULAR["viewport"]["width"], "height": ALTURA_PAINEL_CELULAR})
    pagina.wait_for_timeout(300)
    if rolar_ate is not None:
        rolar_ate.evaluate("e => window.scrollTo(0, e.getBoundingClientRect().top + scrollY - 76)")
    else:
        pagina.evaluate("window.scrollTo(0, 0)")
    pagina.wait_for_timeout(300)


def tela_normal(pagina):
    pagina.set_viewport_size(CELULAR["viewport"])


def conferir_sem_dinheiro(pagina, onde):
    texto = pagina.locator("body").inner_text()
    if "R$" in texto.replace("Preço pago por unidade (R$)", ""):
        raise RuntimeError(f"Apareceu valor em dinheiro para o funcionário em {onde}.")


def montar(navegador, paineis, destino, direcao, fator, pasta):
    larguras = [max(tamanho_png(p)[0] for p in partes) for partes in paineis]
    vao = 16 * fator
    borda = max(1, fator)
    largura_total = (sum(larguras) + vao * (len(paineis) - 1) + 2 * borda * len(paineis)) if direcao == "linha" else max(larguras) + 2 * borda
    letra_px = round(2.8 * largura_total / LARGURA_IMPRESSA_MM)
    corte = f"<div style='height:{12 * fator}px;display:flex;align-items:center'><div style='width:100%;border-top:{max(1, fator)}px dashed #9E9E9E'></div></div>"
    blocos = []
    for i, partes in enumerate(paineis):
        imagens = corte.join(f"<img src='{p.as_uri()}' style='display:block;width:{tamanho_png(p)[0]}px'>" for p in partes)
        letra = f"<div style='font:{letra_px}px Arial, sans-serif;color:#222;text-align:center;margin-top:{6 * fator}px'>({chr(65 + i)})</div>" if len(paineis) > 1 else ""
        blocos.append(f"<div><div style='border:{borda}px solid #BDBDBD;background:#fff'>{imagens}</div>{letra}</div>")
    html = (
        "<html><body style='margin:0;background:#fff'>"
        f"<div id='figura' style='display:inline-flex;flex-direction:{'row' if direcao == 'linha' else 'column'};gap:{vao}px;align-items:flex-start;background:#fff'>"
        + "".join(blocos) + "</div></body></html>"
    )
    arquivo = pasta / f"{destino.stem}.html"
    arquivo.write_text(html, encoding="utf-8")
    contexto = navegador.new_context(viewport={"width": largura_total + 20, "height": 800}, device_scale_factor=1)
    pagina = contexto.new_page()
    pagina.goto(arquivo.as_uri())
    pagina.wait_for_load_state("load")
    pagina.locator("#figura").screenshot(path=str(destino))
    contexto.close()
    return destino


def figura_registros_celular(navegador, token, pasta):
    contexto = novo_contexto(navegador, token, CELULAR)
    pagina = contexto.new_page()
    paineis = []

    abrir(pagina, "/recebimentos?novo=1")
    janela = pagina.get_by_role("dialog")
    escolher(pagina, combo(janela, "Matéria-prima"), "acerola")
    janela.get_by_label("Número do lote").fill("AC-202609-512")
    escolher(pagina, combo(janela, "Fornecedor"), "santa rita")
    janela.get_by_label("Procedência").fill("Fazenda Santa Rita - Barras/PI")
    janela.get_by_label("Nota fiscal").fill("NF-e 5440")
    janela.get_by_label("Quantidade recebida").fill("400")
    preco = janela.get_by_label("Preço pago por unidade (R$)")
    preco.click()
    preco.press_sequentially("3,10")
    janela.get_by_label("Data do recebimento").fill("2026-09-29")
    janela.get_by_label("Validade").fill("2026-10-09")
    desfocar(pagina)
    tela_alta(pagina)
    janela.locator(".painel__corpo").evaluate("e => { e.scrollTop = 0; }")
    pagina.wait_for_timeout(200)
    conferir_sem_dinheiro(pagina, "recebimento")
    pagina.screenshot(path=str(pasta / "05-a.png"))
    paineis.append([pasta / "05-a.png"])
    tela_normal(pagina)

    abrir(pagina, "/lotes/novo")
    escolher(pagina, combo(pagina, "Produto"), "polpa de manga")
    pagina.get_by_label("Quantidade produzida").fill("93")
    pagina.get_by_label("Data de fabricação").fill("2026-09-18")
    escolher(pagina, combo(pagina, "Lote de matéria-prima recebido").first, "202609-478")
    pagina.get_by_label("Quantidade utilizada").first.fill("150")
    desfocar(pagina)
    tela_alta(pagina, rolar_ate=pagina.locator("section.cartao").nth(1))
    conferir_sem_dinheiro(pagina, "lote de produção")
    pagina.screenshot(path=str(pasta / "05-b.png"))
    paineis.append([pasta / "05-b.png"])
    tela_normal(pagina)

    abrir(pagina, "/expedicoes/nova")
    escolher(pagina, combo(pagina, "Cliente"), "frios")
    pagina.get_by_label("Data da expedição").fill("2026-09-30")
    pagina.get_by_label("Nota fiscal").fill("NF 004610")
    desfocar(pagina)
    tela_alta(pagina)
    lote = combo(pagina, "Lote 1")
    lote.evaluate("e => e.focus({preventScroll: true})")
    lote.press("ArrowDown")
    expect(pagina.locator(".campo-busca__painel:visible [role=option]").first).to_be_visible(timeout=8000)
    pagina.evaluate("window.scrollTo(0, 0)")
    pagina.wait_for_timeout(500)
    expect(pagina.locator(".campo-busca__painel:visible [role=option]").first).to_be_visible()
    conferir_sem_dinheiro(pagina, "expedição")
    pagina.screenshot(path=str(pasta / "05-c.png"))
    paineis.append([pasta / "05-c.png"])
    contexto.close()
    return montar(navegador, paineis, FIGURAS / "05-registros-celular.png", "linha", 3, pasta)


def figura_importacao_nfe(navegador, token, pasta):
    contexto = novo_contexto(navegador, token, COMPUTADOR)
    pagina = contexto.new_page()
    abrir(pagina, "/recebimentos/importar")
    pagina.locator("input[type=file]").set_input_files(str(XML_NFE))
    expect(pagina.locator("form li.item").first).to_be_visible(timeout=15000)
    pagina.wait_for_load_state("networkidle")
    pagina.get_by_label("Data do recebimento").fill("2026-10-06")
    caixas = pagina.get_by_label(re.compile("^Quantos kg"))
    if caixas.count():
        caixas.first.fill("10")
    desfocar(pagina)
    nota = pagina.locator("form .cartao").first
    fornecedor = nota.get_by_text("Fornecedor já cadastrado")
    itens = pagina.locator("form .cartao").nth(1)
    faixas = [
        (nota, fornecedor.first if fornecedor.count() else nota),
        (itens.locator(".pilha").first, itens.locator("li.item").nth(1)),
    ]
    partes = recortar(pagina, faixas, pasta, "06")
    contexto.close()
    return montar(navegador, [partes], FIGURAS / "06-importacao-nfe.png", "coluna", 2, pasta)


def marco(pagina, titulo):
    return pagina.locator("li.marco").filter(has=pagina.locator("h3", has_text=titulo)).first


def figura_rastreabilidade(navegador, token, pasta):
    contexto = novo_contexto(navegador, token, COMPUTADOR)
    pagina = contexto.new_page()

    abrir(pagina, f"/rastreabilidade?modo=montante&codigo={quote(LOTE_RASTREADO)}")
    expect(pagina.locator(".ficha__lote")).to_be_visible(timeout=15000)
    origem, destino = marco(pagina, "Origem"), marco(pagina, "Destino")
    cliente = destino.locator("ul.linhas > li").first
    faixas = [
        (pagina.locator(".ficha__lote"), pagina.locator(".ficha__lote")),
        (origem.locator("h3"), origem.locator("ul.linhas > li").first),
        (destino.locator("h3"), cliente.locator(".linha__principal")),
        (cliente.locator("table"), cliente),
    ]
    painel_a = recortar(pagina, faixas, pasta, "07-a")

    materia_prima, lote_mp = RECALL
    opcoes = pedir(f"/api/materias-primas/opcoes?busca={quote(materia_prima)}", token)["data"]
    abrir(pagina, f"/rastreabilidade?modo=jusante&materia_prima_id={opcoes[0]['id']}&lote_mp={quote(lote_mp)}")
    expect(pagina.locator(".ficha__lote")).to_be_visible(timeout=15000)
    lotes, clientes = marco(pagina, "Lotes de produção"), marco(pagina, "Clientes a avisar")
    cliente = clientes.locator("ul > li").first
    consulta = pagina.locator("form.consulta").first
    faixas = [
        (consulta, consulta),
        (pagina.locator(".ficha .regua"), pagina.locator(".ficha .regua")),
        (lotes, lotes),
        (clientes.locator("h3"), cliente.locator(".linha__principal")),
        (cliente.locator(".recebidos"), cliente),
    ]
    painel_b = recortar(pagina, faixas, pasta, "07-b")
    contexto.close()
    return montar(navegador, [painel_a, painel_b], FIGURAS / "07-rastreabilidade.png", "coluna", 2, pasta)


def figura_painel(navegador, token, pasta):
    contexto = novo_contexto(navegador, token, COMPUTADOR)
    pagina = contexto.new_page()
    abrir(pagina, "/painel")
    expect(pagina.locator("section.regua")).to_be_visible(timeout=15000)
    expect(pagina.locator(".cartao canvas").first).to_be_visible(timeout=15000)
    pagina.wait_for_timeout(1500)
    cabecalho, regua, atencao = pagina.locator("header.cabecalho").first, pagina.locator("section.regua").first, pagina.locator("section.quadro-atencao").first
    grafico = pagina.locator(".cartao").filter(has=pagina.locator("canvas")).first
    painel_a = recortar(pagina, [(cabecalho, cabecalho), (regua, regua), (atencao, atencao)], pasta, "09-a")
    painel_b = recortar(pagina, [(grafico, grafico)], pasta, "09-b")
    contexto.close()
    return montar(navegador, [painel_a, painel_b], FIGURAS / "09-painel.png", "coluna", 2, pasta)


def figura_niveis(navegador, tokens, pasta):
    medidas = []
    for nivel, token in tokens:
        contexto = novo_contexto(navegador, token, {**COMPUTADOR, "viewport": {"width": 1280, "height": 1000}})
        pagina = contexto.new_page()
        abrir(pagina, "/")
        menu = pagina.locator("nav").first
        expect(menu.locator("a:visible").last).to_be_visible(timeout=15000)
        medidas.append((contexto, pagina, caixa(menu), caixa(menu.locator("a:visible").last)))
    altura = max(ultimo["y"] + ultimo["h"] for _, _, _, ultimo in medidas) + 16
    paineis = []
    for i, (contexto, pagina, menu, _) in enumerate(medidas):
        destino = pasta / f"10-{i}.png"
        pagina.screenshot(path=str(destino), full_page=True, clip={"x": menu["x"], "y": menu["y"], "width": menu["w"], "height": altura - menu["y"]})
        paineis.append([destino])
        contexto.close()
    return montar(navegador, paineis, FIGURAS / "10-niveis.png", "linha", 2, pasta)


def trecho(arquivo, comeco, quantidade):
    linhas = arquivo.read_text(encoding="utf-8").splitlines()
    inicio = next(n for n, linha in enumerate(linhas) if linha.strip().startswith(comeco))
    bloco = linhas[inicio:inicio + quantidade]
    recuo = min(len(l) - len(l.lstrip()) for l in bloco if l.strip())
    return [l[recuo:] for l in bloco]


def figura_codigo(navegador, pasta):
    permissoes = BACKEND / "config" / "permissoes.php"
    rotas = BACKEND / "routes" / "api.php"
    blocos = [
        ("config/permissoes.php", trecho(permissoes, "$todos =", 2) + [""] + trecho(permissoes, "'lotes' => [", 7)),
        ("routes/api.php", trecho(rotas, "Route::apiResource('lotes'", 4)),
    ]
    corpo = "".join(
        f"<div style='font:13px Arial, sans-serif;color:#555;margin:0 0 6px'>{escape(nome)}</div>"
        f"<pre style='margin:0 0 {0 if i == len(blocos) - 1 else 18}px;padding:14px 16px;background:#F7F7F7;border:1px solid #BDBDBD;border-radius:4px;font:15px/1.45 Consolas, \"Courier New\", monospace;color:#1A1A1A'>{escape(chr(10).join(linhas))}</pre>"
        for i, (nome, linhas) in enumerate(blocos)
    )
    arquivo = pasta / "11.html"
    arquivo.write_text(f"<html><body style='margin:0;background:#fff'><div id='figura' style='display:inline-block;padding:4px'>{corpo}</div></body></html>", encoding="utf-8")
    contexto = navegador.new_context(viewport={"width": 1000, "height": 800}, device_scale_factor=3)
    pagina = contexto.new_page()
    pagina.goto(arquivo.as_uri())
    destino = FIGURAS / "11-codigo-permissoes.png"
    pagina.locator("#figura").screenshot(path=str(destino))
    contexto.close()
    return destino


def main():
    pedidas = set(sys.argv[1:])
    quer = lambda numero: not pedidas or numero in pedidas
    try:
        urllib.request.urlopen(FRONT, timeout=5)
    except OSError:
        sys.exit(f"As telas não estão no ar em {FRONT}. Suba o sistema com iniciar-sistema.bat e rode de novo.")
    env = ler_env()
    FIGURAS.mkdir(exist_ok=True)
    print("Copiando o banco de demonstração para uma base temporária...")
    copiar_banco(env)
    geradas = []
    try:
        with api_na_copia(), tempfile.TemporaryDirectory() as temporaria, sync_playwright() as pw:
            pasta = Path(temporaria)
            gerente = entrar(env.get("SEED_EMAIL_GERENTE", "gerente@polpadovale.com.br"), env["SEED_SENHA_GERENTE"])
            funcionario = entrar(env.get("SEED_EMAIL_FUNCIONARIO", "funcionario@polpadovale.com.br"), env["SEED_SENHA_FUNCIONARIO"])
            navegador = pw.chromium.launch(channel=os.environ.get("NAVEGADOR", "chrome"))
            if quer("05"):
                geradas.append(figura_registros_celular(navegador, funcionario, pasta))
            if quer("06"):
                geradas.append(figura_importacao_nfe(navegador, gerente, pasta))
            if quer("07"):
                geradas.append(figura_rastreabilidade(navegador, gerente, pasta))
            if quer("09"):
                geradas.append(figura_painel(navegador, gerente, pasta))
            if quer("10"):
                geradas.append(figura_niveis(navegador, [("funcionario", funcionario), ("gerente", gerente), ("administrador", token_do_administrador(env))], pasta))
            if quer("11"):
                geradas.append(figura_codigo(navegador, pasta))
            navegador.close()
    finally:
        apagar_copia(env)
        print("Base temporária apagada.")
    for arquivo in geradas:
        largura, altura = tamanho_png(arquivo)
        print(f"{arquivo.name}: {largura}x{altura} px ({altura / largura * LARGURA_IMPRESSA_MM / 10:.1f} cm de altura a 16 cm de largura)")


if __name__ == "__main__":
    main()
