import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

import {
  GRUPOS_DE_NAVEGACAO,
  atalhosPermitidos,
  gruposPermitidos,
  itensDaContaPermitidos,
} from '../src/navegacao.js'

const NIVEIS = ['funcionario', 'gerente', 'administrador']

function lerMatriz() {
  const fonte = readFileSync(new URL('../../backend/config/permissoes.php', import.meta.url), 'utf8')
  const variaveis = {
    $todos: ['funcionario', 'gerente', 'administrador'],
    $gestao: ['gerente', 'administrador'],
    $administracao: ['administrador'],
  }
  const nomes = { Funcionario: 'funcionario', Gerente: 'gerente', Administrador: 'administrador' }
  const porNivel = Object.fromEntries(NIVEIS.map((nivel) => [nivel, new Set()]))
  let recurso = null

  for (const linha of fonte.split('\n')) {
    const inicio = /^ {4}'(\w+)' => \[\s*$/.exec(linha)
    if (inicio) {
      recurso = inicio[1]
      continue
    }
    const acao = /^ {8}'(\w+)' => (\$\w+|\[[^\]]*\]),/.exec(linha)
    if (!acao || !recurso) continue
    const niveis = acao[2].startsWith('$')
      ? variaveis[acao[2]]
      : [...acao[2].matchAll(/Role::(\w+)/g)].map((m) => nomes[m[1]])
    assert.ok(niveis, `não entendi a linha da matriz: ${linha.trim()}`)
    for (const nivel of niveis) porNivel[nivel].add(`${recurso}.${acao[1]}`)
  }

  return porNivel
}

const matriz = lerMatriz()
const podeComo = (nivel) => (permissao) => matriz[nivel].has(permissao)
const menuDe = (nivel) =>
  Object.fromEntries(gruposPermitidos(podeComo(nivel)).map((grupo) => [grupo.titulo, grupo.itens.map((i) => i.rotulo)]))

test('todo item da barra pede uma permissão que existe na matriz', () => {
  const todas = new Set(NIVEIS.flatMap((nivel) => [...matriz[nivel]]))
  for (const item of GRUPOS_DE_NAVEGACAO.flatMap((grupo) => grupo.itens)) {
    assert.ok(todas.has(item.permissao), `${item.rotulo} pede ${item.permissao}, que não está na matriz`)
  }
})

test('quando a rota exige permissão, a barra pede a mesma', () => {
  const rotas = readFileSync(new URL('../src/router/index.js', import.meta.url), 'utf8')
  for (const item of GRUPOS_DE_NAVEGACAO.flatMap((grupo) => grupo.itens)) {
    const rota = new RegExp(`name: '${item.rota.replace('.', '\\.')}',((?:(?!name: ')[\\s\\S])*?)meta: \\{([^}]*)\\}`).exec(rotas)
    assert.ok(rota, `a rota ${item.rota} não existe no roteador`)
    const permissao = /permissao: '([^']+)'/.exec(rota[2])?.[1]
    if (permissao) {
      assert.equal(permissao, item.permissao, `${item.rotulo}: a barra pede ${item.permissao} e a rota pede ${permissao}`)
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
  assert.deepEqual(itensDaContaPermitidos(podeComo('funcionario')).map((i) => i.rotulo), ['Minha conta', 'Dados da empresa'])
  assert.deepEqual(itensDaContaPermitidos(podeComo('administrador')).map((i) => i.rotulo), ['Minha conta'])
})

test('a barra do celular começa pela tela inicial de cada nível', () => {
  assert.deepEqual(atalhosPermitidos(podeComo('funcionario'), 'inicio').map((i) => i.rota), ['inicio', 'lotes', 'estoque'])
  assert.deepEqual(atalhosPermitidos(podeComo('gerente'), 'painel').map((i) => i.rota), ['painel', 'lotes', 'estoque'])
})
