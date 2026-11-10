import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'

import { ACOES_DOS_NIVEIS } from '@/ajuda/niveis'
import NiveisDeAcesso from '@/components/ajuda/NiveisDeAcesso.vue'
import { useAuthStore } from '@/stores/auth'

const REGISTRAR_E_CONSULTAR = [
  'entradas.registrar',
  'lotes.registrar',
  'saidas.registrar',
  'etiquetas.imprimir',
  'etiquetas.ler',
  'estoque.consultar',
  'rastreabilidade.consultar',
]

const GESTAO = [
  ...REGISTRAR_E_CONSULTAR,
  'entradas.corrigir',
  'lotes.corrigir',
  'saidas.corrigir',
  'entradas.excluir',
  'lotes.excluir',
  'saidas.excluir',
  'custos.ver',
  'painel.ver',
  'relatorios.ver',
  'cadastros.gerenciar',
  'auditoria.ver',
]

const PERMISSOES = {
  funcionario: [
    ...REGISTRAR_E_CONSULTAR,
    'entradas.corrigir_proprios',
    'lotes.corrigir_proprios',
    'saidas.corrigir_proprios',
  ],
  gerente: GESTAO,
  administrador: [...GESTAO, 'usuarios.gerenciar', 'configuracoes.editar'],
}

function montarComo(nivel, nivelRotulo, telaInicial) {
  useAuthStore().usuario = {
    nivel_rotulo: nivelRotulo,
    tela_inicial: telaInicial,
    permissoes: PERMISSOES[nivel],
  }
  return mount(NiveisDeAcesso)
}

const itensDaLista = (bloco) => bloco.findAll('ul li').map((item) => item.text())

beforeEach(() => {
  setActivePinia(createPinia())
})

describe('NiveisDeAcesso', () => {
  it('diz o nível e a primeira tela que vêm do servidor', () => {
    const bloco = montarComo('funcionario', 'Funcionário', 'inicio')

    expect(bloco.text()).toContain('Você entra como Funcionário.')
    expect(bloco.text()).toContain('Ao entrar, o sistema abre o Início.')
    expect(bloco.findAll('p strong').map((negrito) => negrito.text())).toEqual(['Funcionário', 'Início'])
  })

  it('a lista do funcionário mostra a correção do dia e não mostra exclusão nem custos', () => {
    const lista = itensDaLista(montarComo('funcionario', 'Funcionário', 'inicio'))

    expect(lista).toContain('Corrigir o que você registrou hoje, enquanto ainda não foi usado na etapa seguinte.')
    expect(lista.some((item) => item.startsWith('Excluir'))).toBe(false)
    expect(lista.some((item) => item.startsWith('Ver o custo'))).toBe(false)
  })

  it('a tabela mostra os três níveis em todas as linhas, com o nome do nível em cada célula no celular', () => {
    const bloco = montarComo('gerente', 'Gerente', 'painel')
    const linhas = bloco.findAll('tbody tr')

    expect(bloco.findAll('thead th').map((celula) => celula.text())).toEqual([
      'O que faz',
      'Funcionário',
      'Gerente',
      'Administrador',
    ])
    expect(linhas).toHaveLength(ACOES_DOS_NIVEIS.length)
    expect(linhas[0].findAll('td').map((celula) => celula.attributes('data-rotulo'))).toEqual([
      'Funcionário',
      'Gerente',
      'Administrador',
    ])
  })

  it('só o administrador lê como mudar o nível na tela de usuários', () => {
    expect(montarComo('administrador', 'Administrador', 'painel').text()).toContain(
      'Para mudar o nível de uma pessoa, use Editar na tela Usuários.',
    )
    expect(montarComo('gerente', 'Gerente', 'painel').text()).toContain(
      'Quem muda o nível de acesso é o administrador.',
    )
  })
})
