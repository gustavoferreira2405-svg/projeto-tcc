import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

import { PARTES, TOPICOS, podeVer, topicosVisiveis } from '../src/ajuda/index.js'
import { textosEmNegrito } from '../src/ajuda/texto.js'
import { NIVEIS, matriz, podeComo, todasAsPermissoes } from './apoio/matriz.js'
import { rotaDoRoteador } from './apoio/rotas.js'

const PARA_TODOS = [
  'o-que-o-sistema-faz',
  'tres-registros',
  'niveis-de-acesso',
  'trocar-senha',
  'entrar-de-novo',
  'esqueci-a-senha',
  'nao-consigo-entrar',
]

const TEXTOS_COM_NUMERO = [{ padrao: /^Imprimir etiquetas \(\d+\)$/, naTela: 'Imprimir etiquetas (' }]

const visiveisPara = (nivel) => new Set(topicosVisiveis(podeComo(nivel)).map((topico) => topico.id))

const guias = TOPICOS.filter((topico) => topico.parte === 'passo-a-passo').map((topico) => topico.id)

const textosDoTopico = (topico) =>
  [
    ...(topico.paragrafos ?? []),
    topico.objetivo,
    ...(topico.passos ?? []),
    ...[].concat(topico.resposta ?? []),
    topico.definicao,
  ].filter(Boolean)

const frases = (texto) => texto.split(/(?<=[.!?])\s+/).filter(Boolean).length

function arquivosVue(pasta) {
  return readdirSync(pasta, { withFileTypes: true }).flatMap((item) => {
    const caminho = join(pasta, item.name)
    if (item.isDirectory()) return arquivosVue(caminho)
    return item.name.endsWith('.vue') ? [caminho] : []
  })
}

const pastaDasTelas = fileURLToPath(new URL('../src/', import.meta.url))
const textoDasTelas = [...arquivosVue(pastaDasTelas), join(pastaDasTelas, 'navegacao.js')]
  .map((arquivo) => readFileSync(arquivo, 'utf8'))
  .join('\n')

test('as quatro partes, na ordem, e cada tópico numa delas', () => {
  assert.deepEqual(
    PARTES.map((parte) => parte.id),
    ['primeiros-passos', 'passo-a-passo', 'perguntas', 'glossario'],
  )
  for (const topico of TOPICOS) {
    assert.ok(PARTES.some((parte) => parte.id === topico.parte), `${topico.id} sem parte`)
  }
})

test('os endereços dos tópicos não se repetem e são válidos', () => {
  const ids = TOPICOS.map((topico) => topico.id)
  assert.equal(new Set(ids).size, ids.length, 'há endereço repetido')
  for (const id of ids) {
    assert.match(id, /^[a-z0-9]+(?:-[a-z0-9]+)*$/, `endereço inválido: ${id}`)
  }
})

test('relacionados e "se não der certo" apontam para tópicos que existem', () => {
  const ids = new Set(TOPICOS.map((topico) => topico.id))
  for (const topico of TOPICOS) {
    for (const ligado of [...(topico.relacionados ?? []), ...(topico.seNaoDerCerto ?? [])]) {
      assert.ok(ids.has(ligado), `${topico.id} aponta para ${ligado}, que não existe`)
      assert.notEqual(ligado, topico.id, `${topico.id} aponta para ele mesmo`)
    }
  }
})

test('toda permissão e toda permissão que esconde existem na matriz', () => {
  for (const topico of TOPICOS) {
    for (const permissao of [...[].concat(topico.permissao ?? []), ...[].concat(topico.semPermissao ?? [])]) {
      assert.ok(todasAsPermissoes.has(permissao), `${topico.id} usa ${permissao}, que não está na matriz`)
    }
  }
})

test('só os sete tópicos gerais ficam sem permissão', () => {
  for (const topico of TOPICOS) {
    const declarou = 'semPermissao' in topico || topico.permissao !== undefined
    assert.ok(declarou, `${topico.id} não diz qual permissão o mostra`)
  }
  assert.deepEqual(
    TOPICOS.filter((topico) => topico.permissao === null).map((topico) => topico.id).sort(),
    [...PARA_TODOS].sort(),
  )
})

test('a permissão em lista basta uma; a que esconde vale para quem não a tem', () => {
  assert.equal(podeVer({ permissao: ['a', 'b'] }, (permissao) => permissao === 'b'), true)
  assert.equal(podeVer({ permissao: ['a', 'b'] }, () => false), false)
  assert.equal(podeVer({ permissao: null }, () => false), true)
  assert.equal(podeVer({ semPermissao: 'a' }, (permissao) => permissao === 'a'), false)
  assert.equal(podeVer({ semPermissao: 'a' }, () => false), true)
})

test('para cada nível, o botão Abrir leva a uma tela que existe e que o nível pode abrir', () => {
  for (const nivel of NIVEIS) {
    for (const topico of topicosVisiveis(podeComo(nivel)).filter((topico) => topico.tela)) {
      const rota = rotaDoRoteador(topico.tela)
      assert.ok(rota, `${topico.id} abre ${topico.tela}, que não existe no roteador`)
      assert.ok(
        !rota.permissao || matriz[nivel].has(rota.permissao),
        `${nivel} vê ${topico.id}, mas não pode abrir ${topico.tela}`,
      )
    }
  }
})

test('o funcionário não vê os guias de cadastrar, excluir, custo, painel, auditoria, usuários e dados da empresa', () => {
  const visiveis = visiveisPara('funcionario')
  for (const id of [
    'cadastrar',
    'excluir-registro',
    'consultar-custo',
    'ler-painel',
    'consultar-auditoria',
    'gerenciar-usuarios',
    'dados-da-empresa',
  ]) {
    assert.ok(!visiveis.has(id), `o funcionário vê ${id}`)
  }
})

test('o gerente não vê os guias de usuários e dados da empresa', () => {
  const visiveis = visiveisPara('gerente')
  assert.ok(!visiveis.has('gerenciar-usuarios'))
  assert.ok(!visiveis.has('dados-da-empresa'))
  assert.deepEqual(
    guias.filter((id) => !visiveis.has(id)),
    ['gerenciar-usuarios', 'dados-da-empresa'],
  )
})

test('o administrador vê todos os guias', () => {
  const visiveis = visiveisPara('administrador')
  assert.deepEqual(
    guias.filter((id) => !visiveis.has(id)),
    [],
  )
})

test('as perguntas de "por que não vejo" aparecem só para quem não tem a permissão', () => {
  for (const topico of TOPICOS.filter((topico) => topico.semPermissao)) {
    for (const nivel of NIVEIS) {
      assert.equal(
        visiveisPara(nivel).has(topico.id),
        !matriz[nivel].has(topico.semPermissao),
        `${topico.id} para ${nivel}`,
      )
    }
  }
  const quemVe = (id) => NIVEIS.filter((nivel) => visiveisPara(nivel).has(id))
  assert.deepEqual(quemVe('valores-em-dinheiro'), ['funcionario'])
  assert.deepEqual(quemVe('por-que-nao-vejo-o-painel'), ['funcionario'])
  assert.deepEqual(quemVe('por-que-nao-consigo-excluir'), ['funcionario'])
  assert.deepEqual(quemVe('por-que-nao-vejo-usuarios'), ['funcionario', 'gerente'])
  assert.deepEqual(quemVe('corrigir-registro-de-ontem'), ['funcionario'])
  assert.deepEqual(quemVe('cliente-fora-da-lista'), ['funcionario'])
  assert.deepEqual(quemVe('cliente-fora-da-lista-cadastrar'), ['gerente', 'administrador'])
})

test('todo texto em negrito existe na tela', () => {
  for (const topico of TOPICOS) {
    for (const texto of textosDoTopico(topico)) {
      assert.equal((texto.match(/\*/g) ?? []).length % 2, 0, `${topico.id}: asterisco sem par em "${texto}"`)
      for (const negrito of textosEmNegrito(texto)) {
        const comNumero = TEXTOS_COM_NUMERO.find((regra) => regra.padrao.test(negrito))
        assert.ok(
          textoDasTelas.includes(comNumero ? comNumero.naTela : negrito),
          `${topico.id}: "${negrito}" não está em nenhuma tela`,
        )
      }
    }
  }
})

test('guias de três a seis passos, respostas de até quatro frases e termos de uma ou duas', () => {
  for (const topico of TOPICOS) {
    if (topico.passos) {
      assert.ok(topico.passos.length >= 3 && topico.passos.length <= 6, `${topico.id}: ${topico.passos.length} passos`)
    }
    if (topico.resposta) {
      assert.ok(frases([].concat(topico.resposta).join(' ')) <= 4, `${topico.id}: resposta longa`)
    }
    if (topico.definicao) {
      assert.ok(frases(topico.definicao) <= 2, `${topico.id}: definição longa`)
    }
  }
})

test('o glossário fica em ordem alfabética', () => {
  const titulos = TOPICOS.filter((topico) => topico.parte === 'glossario').map((topico) => topico.titulo)
  assert.deepEqual(titulos, [...titulos].sort((a, b) => a.localeCompare(b, 'pt-BR')))
})
