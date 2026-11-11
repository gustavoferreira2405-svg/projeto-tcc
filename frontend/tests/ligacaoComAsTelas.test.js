import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { join, relative } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

import { TOPICOS, topicosVisiveis } from '../src/ajuda/index.js'
import { NIVEIS, matriz, podeComo } from './apoio/matriz.js'
import { rotasDaTela } from './apoio/rotas.js'

const SRC = fileURLToPath(new URL('../src/', import.meta.url))

function arquivosVue(pasta) {
  return readdirSync(pasta, { withFileTypes: true }).flatMap((item) => {
    const caminho = join(pasta, item.name)
    if (item.isDirectory()) return arquivosVue(caminho)
    return item.name.endsWith('.vue') ? [caminho] : []
  })
}

const topicoDoAtributo = (atributos) => /(?:^|\s)topico="([^"]+)"/.exec(atributos)?.[1] ?? null

function caixasDaTela(fonte) {
  const caixas = [...fonte.matchAll(/<ComoFunciona\b([^>]*)>/g)].map(([, atributos]) => topicoDoAtributo(atributos))
  if (fonte.includes('<template #ajuda>')) {
    const cabecalho = /<CabecalhoPagina\b([^>]*)>/.exec(fonte)
    caixas.push(cabecalho ? topicoDoAtributo(cabecalho[1]) : null)
  }
  return caixas
}

const telas = arquivosVue(join(SRC, 'views'))
  .map((arquivo) => ({
    caminho: relative(SRC, arquivo).replaceAll('\\', '/'),
    caixas: caixasDaTela(readFileSync(arquivo, 'utf8')),
  }))
  .filter((tela) => tela.caixas.length > 0)

const ids = new Map(TOPICOS.map((topico) => [topico.id, topico]))

const quemAbre = (rota) => NIVEIS.filter((nivel) => !rota.permissao || matriz[nivel].has(rota.permissao))

const veOTopico = (nivel, id) => topicosVisiveis(podeComo(nivel)).some((topico) => topico.id === id)

test('as 15 caixas "Como funciona" das telas levam a um guia do passo a passo', () => {
  assert.equal(telas.flatMap((tela) => tela.caixas).length, 15)
  for (const { caminho, caixas } of telas) {
    for (const id of caixas) {
      assert.ok(id, `${caminho}: caixa "Como funciona" sem tópico`)
      assert.ok(ids.has(id), `${caminho}: o tópico ${id} não existe`)
      assert.equal(ids.get(id).parte, 'passo-a-passo', `${caminho}: ${id} não é um guia, e o link diz "passo a passo"`)
    }
  }
})

test('todo nível que abre a tela vê o tópico da caixa', () => {
  for (const { caminho, caixas } of telas) {
    const rotas = rotasDaTela(caminho)
    assert.ok(rotas.length > 0, `${caminho} não aparece no roteador`)
    for (const rota of rotas) {
      for (const nivel of quemAbre(rota)) {
        for (const id of caixas) {
          assert.ok(veOTopico(nivel, id), `${nivel} abre ${rota.nome}, mas não vê ${id}`)
        }
      }
    }
  }
})

test('os primeiros passos do Painel levam ao tópico da conta nova, que todo nível com o Painel vê', () => {
  const quadro = readFileSync(join(SRC, 'components/conta/PrimeirosPassos.vue'), 'utf8')
  const id = /name: 'ajuda', params: \{ topico: '([^']+)' \}/.exec(quadro)?.[1]
  assert.equal(id, 'conta-nova')
  assert.ok(readFileSync(join(SRC, 'views/dashboard/PainelView.vue'), 'utf8').includes('<PrimeirosPassos'))

  for (const rota of rotasDaTela('views/dashboard/PainelView.vue')) {
    for (const nivel of quemAbre(rota)) {
      assert.ok(veOTopico(nivel, id), `${nivel} abre o Painel, mas não vê ${id}`)
    }
  }
})
