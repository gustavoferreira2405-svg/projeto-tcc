import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'

export const NIVEIS = ['funcionario', 'gerente', 'administrador']

export function lerMatriz() {
  const fonte = readFileSync(new URL('../../../backend/config/permissoes.php', import.meta.url), 'utf8')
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

export const matriz = lerMatriz()

export const todasAsPermissoes = new Set(NIVEIS.flatMap((nivel) => [...matriz[nivel]]))

export const podeComo = (nivel) => (permissao) => matriz[nivel].has(permissao)
