import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

import { useAuthStore } from '@/stores/auth'
import CentralDeAjudaView from '@/views/ajuda/CentralDeAjudaView.vue'

import { PERMISSOES_DOS_NIVEIS, USUARIOS_DE_TESTE } from './apoio/permissoesDosNiveis.js'

vi.mock('@/router', () => ({ podeAbrir: () => false }))

let montadas = []

async function abrirComo(nivel, caminho = '/ajuda') {
  useAuthStore().usuario = { ...USUARIOS_DE_TESTE[nivel], permissoes: PERMISSOES_DOS_NIVEIS[nivel] }
  const roteador = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/ajuda/:topico?', name: 'ajuda', component: CentralDeAjudaView }],
  })
  await roteador.push(caminho)
  const pagina = mount(CentralDeAjudaView, { global: { plugins: [roteador] } })
  montadas.push(pagina)
  await flushPromises()
  return pagina
}

async function buscar(pagina, termo) {
  await pagina.get('input[type="search"]').setValue(termo)
  await vi.advanceTimersByTimeAsync(300)
}

const titulos = (pagina) => pagina.findAll('.topico__botao').map((botao) => botao.text())
const anuncio = (pagina) => pagina.get('.central__anuncio').text()

beforeEach(() => {
  setActivePinia(createPinia())
  vi.useFakeTimers({ toFake: ['setTimeout', 'clearTimeout'] })
})

afterEach(() => {
  montadas.forEach((pagina) => pagina.unmount())
  montadas = []
  vi.useRealTimers()
})

describe('busca da central de ajuda', () => {
  it('mostra só os tópicos que têm a palavra e destaca a palavra no título', async () => {
    const pagina = await abrirComo('funcionario')
    const todos = titulos(pagina).length

    await buscar(pagina, 'nota')

    expect(titulos(pagina)).toContain('Importar a nota fiscal (XML da NF-e)')
    expect(titulos(pagina)).not.toContain('Trocar a senha')
    expect(titulos(pagina).length).toBeLessThan(todos)
    const titulo = pagina.findAll('.topico__botao').find((botao) => botao.text().startsWith('Importar a nota'))
    expect(titulo.findAll('mark').map((marca) => marca.text())).toEqual(['nota'])
  })

  it('anuncia quantos tópicos encontrou', async () => {
    const pagina = await abrirComo('funcionario')
    expect(anuncio(pagina)).toBe('')

    await buscar(pagina, 'nota')

    expect(anuncio(pagina)).toMatch(/^\d+ tópicos encontrados para "nota"\.$/)
    expect(pagina.get('.central__anuncio').attributes('aria-live')).toBe('polite')
  })

  it('sem resultado, mostra o que procurou e as palavras para tentar, com o mesmo nome para quem vê e quem ouve', async () => {
    const pagina = await abrirComo('gerente')

    await buscar(pagina, 'xyzzy')

    const paraLeitor = pagina.get('.central__anuncio .apenas-leitor').text()
    expect(anuncio(pagina)).toBe(
      'Nenhum tópico encontrado para "xyzzy". Tente outra palavra, como "lote", "etiqueta" ou "senha".',
    )
    expect(paraLeitor).toBe('Tente outra palavra, como "lote", "etiqueta" ou "senha".')
    expect(anuncio(pagina).replace(paraLeitor, '').trim()).toBe('Nenhum tópico encontrado para "xyzzy".')
    const lista = pagina.get('.central__sugestoes')
    const nomeDaLista = pagina.get(`#${lista.attributes('aria-labelledby')}`)
    expect(nomeDaLista.text()).toBe('Tente uma destas palavras:')
    expect(nomeDaLista.element.closest('.apenas-leitor')).toBeNull()
    expect(nomeDaLista.element.nextElementSibling).toBe(lista.element)
    expect(lista.attributes('aria-label')).toBeUndefined()
    expect(titulos(pagina)).toEqual([])
    const sugestoes = pagina.findAll('.central__sugestoes button')
    expect(sugestoes.map((botao) => botao.text())).toEqual(['lote', 'etiqueta', 'senha'])

    await sugestoes[2].trigger('click')
    await vi.advanceTimersByTimeAsync(300)

    expect(pagina.get('input[type="search"]').element.value).toBe('senha')
    expect(titulos(pagina)).toContain('Trocar a senha')
  })

  it('procura só no que o nível vê', async () => {
    const pagina = await abrirComo('funcionario')

    await buscar(pagina, 'custo')

    expect(titulos(pagina)).toContain('Por que não vejo valores em dinheiro?')
    expect(titulos(pagina)).not.toContain('Consultar o custo de matéria-prima')
  })

  it('mostra o trecho com a palavra quando ela está só no texto do tópico', async () => {
    const pagina = await abrirComo('funcionario')

    await buscar(pagina, 'vencido')

    const bloco = pagina.get('#topico-materia-prima-fora-da-lista')
    const trecho = bloco.get('.topico__trecho')
    expect(trecho.find('mark').text()).toBe('vencido')
    expect(bloco.get('.topico__botao').attributes('aria-describedby')).toBe(trecho.attributes('id'))
  })
})

describe('endereço de um tópico', () => {
  it('abre o tópico do endereço, sem aviso', async () => {
    const pagina = await abrirComo('funcionario', '/ajuda/trocar-senha')

    expect(pagina.get('#topico-trocar-senha .topico__botao').attributes('aria-expanded')).toBe('true')
    expect(pagina.find('.central__aviso').exists()).toBe(false)
  })

  it('um tópico que não existe mostra a central com um aviso curto', async () => {
    const pagina = await abrirComo('gerente', '/ajuda/nao-existe')

    expect(pagina.get('.central__aviso').text()).toBe(
      'O tópico do link não está na sua central de ajuda. Procure o assunto na busca.',
    )
    expect(titulos(pagina).length).toBeGreaterThan(0)
  })

  it('um tópico que o nível não vê recebe o mesmo aviso, sem mostrar o conteúdo', async () => {
    const pagina = await abrirComo('funcionario', '/ajuda/consultar-custo')

    expect(pagina.find('.central__aviso').exists()).toBe(true)
    expect(pagina.find('#topico-consultar-custo').exists()).toBe(false)
  })
})
