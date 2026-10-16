import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const SRC = fileURLToPath(new URL('../src/', import.meta.url))
const ler = (caminho) => readFileSync(join(SRC, caminho), 'utf8')
const css = ler('assets/base.css')

const tokens = Object.fromEntries(
  [...css.match(/:root\s*\{([^}]*)\}/)[1].matchAll(/(--[\w-]+):\s*([^;]+);/g)].map(([, nome, valor]) => [
    nome,
    valor.trim(),
  ]),
)

function cor(nome) {
  const valor = tokens[nome]
  assert.ok(valor, `o token ${nome} sumiu do :root`)
  const referencia = valor.match(/^var\((--[\w-]+)\)$/)
  return referencia ? cor(referencia[1]) : valor.toLowerCase()
}

function regra(seletor) {
  const escapado = seletor.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
  const achado = css.match(new RegExp(`(?:^|\\n)${escapado}\\s*\\{([^}]*)\\}`))
  assert.ok(achado, `a regra ${seletor} sumiu do base.css`)
  return achado[1]
}

function luminancia(hex) {
  const canais = hex
    .slice(1)
    .match(/../g)
    .map((par) => parseInt(par, 16) / 255)
    .map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4))
  return 0.2126 * canais[0] + 0.7152 * canais[1] + 0.0722 * canais[2]
}

function contraste(a, b) {
  const [clara, escura] = [luminancia(a), luminancia(b)].sort((x, y) => y - x)
  return (clara + 0.05) / (escura + 0.05)
}

function arquivosVue(pasta) {
  return readdirSync(join(SRC, pasta), { recursive: true })
    .filter((nome) => nome.endsWith('.vue'))
    .map((nome) => join(pasta, nome))
}

test('os avisos guardam o amarelo claro da versão anterior', () => {
  assert.equal(cor('--atencao-fundo'), '#fdf1df')
  assert.equal(cor('--atencao-borda'), '#efc88f')
  assert.equal(cor('--atencao-texto'), '#7a3c06')
})

test('o texto sobre o amarelo passa no contraste AA', () => {
  const fundo = cor('--atencao-fundo')
  for (const nome of ['--atencao-texto', '--cinza-900', '--cinza-500', '--verde-700']) {
    const medido = contraste(cor(nome), fundo)
    assert.ok(medido >= 4.5, `${nome} sobre o amarelo tem ${medido.toFixed(2)}:1, abaixo de 4,5:1`)
  }
})

test('o quadro de atenção tem fundo, borda e ícone', () => {
  const quadro = regra('.quadro-atencao')
  assert.match(quadro, /background:\s*var\(--atencao-fundo\)/)
  assert.match(quadro, /border:\s*1px solid var\(--atencao-borda\)/)
  assert.match(regra('.quadro-atencao__titulo::before'), /var\(--icone-alerta\)/)
})

test('selos e avisos em linha usam os mesmos tokens e o ícone', () => {
  assert.match(regra('.etiqueta--alerta'), /background:\s*var\(--atencao-fundo\)/)
  assert.match(regra('.etiqueta--alerta::before'), /var\(--icone-alerta\)/)
  assert.match(regra('.alerta--atencao'), /background:\s*var\(--atencao-fundo\)/)
  assert.match(regra('.alerta__rotulo::before'), /var\(--icone-alerta\)/)
})

test('painel e estoque mostram os alertas no quadro de atenção', () => {
  assert.match(ler('views/dashboard/PainelView.vue'), /class="quadro-atencao[ "]/)
  assert.match(ler('views/estoque/EstoqueView.vue'), /'quadro-atencao'/)
})

test('todo aviso em linha traz o rótulo Atenção', () => {
  const arquivos = [...arquivosVue('views'), ...arquivosVue('components')]
  let total = 0
  for (const arquivo of arquivos) {
    const fonte = ler(arquivo)
    const avisos = fonte.match(/class="alerta alerta--atencao"/g)?.length ?? 0
    const rotulados =
      fonte.match(/class="alerta alerta--atencao"[^>]*>\s*<strong class="alerta__rotulo">Atenção\.<\/strong>/g)
        ?.length ?? 0
    assert.equal(rotulados, avisos, `${arquivo} tem aviso sem o rótulo Atenção`)
    total += avisos
  }
  assert.ok(total > 0, 'nenhum aviso em linha encontrado')
})
