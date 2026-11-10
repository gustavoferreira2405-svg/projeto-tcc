import assert from 'node:assert/strict'
import { test } from 'node:test'

import { SUGESTOES_DE_BUSCA, buscarTopicos, trechoDoTopico } from '../src/ajuda/busca.js'
import { topicosVisiveis } from '../src/ajuda/index.js'
import { NIVEIS, podeComo } from './apoio/matriz.js'

const doNivel = (nivel) => topicosVisiveis(podeComo(nivel))
const achados = (nivel, termo) => buscarTopicos(doNivel(nivel), termo).map((topico) => topico.id)
const topicoDo = (nivel, id) => doNivel(nivel).find((topico) => topico.id === id)

test('"nota" acha o guia da nota fiscal em todos os níveis', () => {
  for (const nivel of NIVEIS) {
    assert.ok(achados(nivel, 'nota').includes('importar-nota-fiscal'), nivel)
  }
})

test('"validade" acha o termo e as perguntas sobre vencidos', () => {
  for (const nivel of NIVEIS) {
    const ids = achados(nivel, 'validade')
    for (const id of ['validade', 'materia-prima-fora-da-lista', 'lote-fora-da-expedicao']) {
      assert.ok(ids.includes(id), `${nivel}: "validade" não achou ${id}`)
    }
  }
})

test('a busca ignora acento, maiúscula e a ordem das palavras', () => {
  assert.ok(achados('funcionario', 'EXPEDICAO').includes('registrar-expedicao'))
  assert.ok(achados('funcionario', 'prima materia').includes('materia-prima-principal'))
  assert.ok(achados('funcionario', '  recebimento   código ').includes('codigo-do-recebimento'))
})

test('a busca também procura nas palavras de cada tópico', () => {
  const ids = achados('funcionario', 'DANFE')
  assert.ok(ids.includes('importar-nota-fiscal'))
  assert.ok(ids.includes('nf-e'))
})

test('a busca só olha os tópicos e as frases que o nível vê', () => {
  const doFuncionario = achados('funcionario', 'custo')
  assert.ok(doFuncionario.includes('valores-em-dinheiro'))
  assert.ok(!doFuncionario.includes('consultar-custo'))
  assert.ok(!doFuncionario.includes('custo-de-materia-prima'))

  assert.ok(achados('gerente', 'vezes o preço pago nele').includes('tres-registros'))
  assert.ok(!achados('funcionario', 'vezes o preço pago nele').includes('tres-registros'))
})

test('sem palavra, a busca devolve tudo; palavra que não existe não acha nada', () => {
  assert.equal(achados('gerente', '   ').length, doNivel('gerente').length)
  assert.deepEqual(achados('gerente', 'xyzzy'), [])
})

test('cada sugestão de busca acha tópicos para todos os níveis', () => {
  for (const nivel of NIVEIS) {
    for (const palavra of SUGESTOES_DE_BUSCA) {
      assert.ok(achados(nivel, palavra).length > 0, `${nivel}: "${palavra}" não acha nada`)
    }
  }
})

test('o trecho mostra a frase onde a palavra aparece, e nada quando ela já está no título', () => {
  const trecho = trechoDoTopico(topicoDo('funcionario', 'materia-prima-fora-da-lista'), 'vencido')
  assert.match(trecho, /vencido/)
  assert.ok(!trecho.includes('*'))

  assert.equal(trechoDoTopico(topicoDo('funcionario', 'importar-nota-fiscal'), 'nota'), '')
  assert.equal(trechoDoTopico(topicoDo('funcionario', 'importar-nota-fiscal'), 'DANFE'), '')
})

test('o trecho de uma frase longa fica em volta da palavra', () => {
  const comeco = 'uma frase de abertura bem comprida, com muitas palavras que não interessam a quem procura, '.repeat(3)
  const topico = { titulo: 'Título', paragrafos: [`Esta é ${comeco}e aqui aparece a palavra procurada, no fim da frase longa.`] }
  const trecho = trechoDoTopico(topico, 'procurada')

  assert.match(trecho, /procurada/)
  assert.ok(trecho.startsWith('…'))
  assert.ok(trecho.length <= 162, `${trecho.length} caracteres`)
})
