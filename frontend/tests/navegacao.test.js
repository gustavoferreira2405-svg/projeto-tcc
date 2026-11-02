import assert from 'node:assert/strict'
import { test } from 'node:test'

import {
  GRUPOS_DE_NAVEGACAO,
  atalhosPermitidos,
  gruposPermitidos,
  itensDaContaPermitidos,
} from '../src/navegacao.js'
import { NIVEIS, podeComo, todasAsPermissoes } from './apoio/matriz.js'
import { rotaDoRoteador } from './apoio/rotas.js'

const menuDe = (nivel) =>
  Object.fromEntries(gruposPermitidos(podeComo(nivel)).map((grupo) => [grupo.titulo, grupo.itens.map((i) => i.rotulo)]))

test('todo item da barra pede uma permissão que existe na matriz', () => {
  for (const item of GRUPOS_DE_NAVEGACAO.flatMap((grupo) => grupo.itens)) {
    assert.ok(todasAsPermissoes.has(item.permissao), `${item.rotulo} pede ${item.permissao}, que não está na matriz`)
  }
})

test('quando a rota exige permissão, a barra pede a mesma', () => {
  for (const item of GRUPOS_DE_NAVEGACAO.flatMap((grupo) => grupo.itens)) {
    const rota = rotaDoRoteador(item.rota)
    assert.ok(rota, `a rota ${item.rota} não existe no roteador`)
    if (rota.permissao) {
      assert.equal(rota.permissao, item.permissao, `${item.rotulo}: a barra pede ${item.permissao} e a rota pede ${rota.permissao}`)
    }
  }
})

test('o funcionário vê só operação e cadastros', () => {
  assert.deepEqual(menuDe('funcionario'), {
    Operação: ['Início', 'Recebimentos', 'Lotes de produção', 'Expedições', 'Estoque', 'Rastreabilidade'],
    Cadastros: ['Produtos', 'Matérias-primas', 'Fornecedores', 'Clientes'],
  })
})

test('o gerente vê gestão e a auditoria, mas não usuários nem empresa', () => {
  assert.deepEqual(menuDe('gerente'), {
    Operação: ['Início', 'Recebimentos', 'Lotes de produção', 'Expedições', 'Estoque', 'Rastreabilidade'],
    Gestão: ['Painel', 'Custo de matéria-prima'],
    Cadastros: ['Produtos', 'Matérias-primas', 'Fornecedores', 'Clientes'],
    Administração: ['Auditoria'],
  })
})

test('o administrador vê tudo', () => {
  assert.deepEqual(menuDe('administrador').Administração, ['Usuários', 'Auditoria', 'Empresa'])
  assert.equal(Object.keys(menuDe('administrador')).length, 4)
})

test('os dados da empresa ficam no menu da conta só para quem não os edita', () => {
  assert.deepEqual(itensDaContaPermitidos(podeComo('funcionario')).map((i) => i.rotulo), [
    'Minha conta',
    'Dados da empresa',
    'Central de ajuda',
  ])
  assert.deepEqual(itensDaContaPermitidos(podeComo('administrador')).map((i) => i.rotulo), ['Minha conta', 'Central de ajuda'])
})

test('a central de ajuda está no menu da conta de todos os níveis e a rota não pede permissão', () => {
  for (const nivel of NIVEIS) {
    assert.ok(itensDaContaPermitidos(podeComo(nivel)).some((item) => item.rota === 'ajuda'), `${nivel} sem a central de ajuda`)
  }
  assert.deepEqual(rotaDoRoteador('ajuda'), { permissao: null })
})

test('a barra do celular começa pela tela inicial de cada nível', () => {
  assert.deepEqual(atalhosPermitidos(podeComo('funcionario'), 'inicio').map((i) => i.rota), ['inicio', 'lotes', 'estoque'])
  assert.deepEqual(atalhosPermitidos(podeComo('gerente'), 'painel').map((i) => i.rota), ['painel', 'lotes', 'estoque'])
})
