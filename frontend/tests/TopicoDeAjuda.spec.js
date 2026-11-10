import { mount } from '@vue/test-utils'
import { describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

import TopicoDeAjuda from '@/components/ajuda/TopicoDeAjuda.vue'
import { podeAbrir } from '@/router'

vi.mock('@/router', () => ({ podeAbrir: vi.fn(() => true) }))

const vazia = { template: '<div />' }

const roteador = createRouter({
  history: createMemoryHistory(),
  routes: [
    { path: '/', component: vazia },
    { path: '/ajuda/:topico?', name: 'ajuda', component: vazia },
    { path: '/lotes/novo', name: 'lotes.novo', component: vazia, meta: { titulo: 'Registrar lote' } },
  ],
})

const guia = {
  id: 'registrar-lote',
  titulo: 'Registrar um lote de produção',
  objetivo: 'Registre o que foi produzido.',
  passos: ['Use o botão *Lançar* e escolha *Lote de produção*.', 'Informe a quantidade.', 'Salve.'],
  seNaoDerCerto: ['qr-code-nao-leu', 'tópico-que-a-pessoa-não-vê'],
  tela: 'lotes.novo',
  relacionados: ['rendimento'],
}

const visiveis = new Map([
  ['qr-code-nao-leu', { id: 'qr-code-nao-leu', titulo: 'O QR Code não leu. O que fazer?' }],
  ['rendimento', { id: 'rendimento', titulo: 'Rendimento' }],
])

async function montar(props = {}) {
  await roteador.push('/')
  return mount(TopicoDeAjuda, {
    props: { topico: guia, aberto: false, visiveis, ...props },
    global: { plugins: [roteador] },
  })
}

describe('TopicoDeAjuda', () => {
  it('o título é um botão que abre e fecha o bloco', async () => {
    const bloco = await montar()
    const botao = bloco.get('h3 button')
    const corpo = () => bloco.get(`#${botao.attributes('aria-controls')}`)

    expect(botao.attributes('aria-expanded')).toBe('false')
    expect(corpo().attributes('style')).toContain('display: none')

    await botao.trigger('click')
    expect(bloco.emitted('alternar')).toHaveLength(1)

    await bloco.setProps({ aberto: true })
    expect(botao.attributes('aria-expanded')).toBe('true')
    expect(corpo().attributes('style') ?? '').not.toContain('display: none')
  })

  it('o negrito sai dos asteriscos, sem HTML no texto', async () => {
    const passo = (await montar({ aberto: true })).findAll('ol li')[0]

    expect(passo.text()).toBe('Use o botão Lançar e escolha Lote de produção.')
    expect(passo.findAll('strong').map((negrito) => negrito.text())).toEqual(['Lançar', 'Lote de produção'])
  })

  it('liga só aos tópicos que a pessoa vê', async () => {
    const links = (await montar({ aberto: true }))
      .findAll('.topico__ligacoes a')
      .map((link) => [link.text(), link.attributes('href')])

    expect(links).toEqual([
      ['O QR Code não leu. O que fazer?', '/ajuda/qr-code-nao-leu'],
      ['Rendimento', '/ajuda/rendimento'],
    ])
  })

  it('só o tópico dos níveis mostra o quadro do nível da pessoa', async () => {
    await roteador.push('/')
    const montarTopico = (topico) =>
      mount(TopicoDeAjuda, {
        props: { topico, aberto: true, visiveis },
        global: { plugins: [roteador], stubs: { NiveisDeAcesso: true } },
      })
    const niveis = { id: 'niveis-de-acesso', titulo: 'O que cada nível pode fazer', paragrafos: ['Texto.'], especial: 'niveis' }

    expect(montarTopico(niveis).findComponent({ name: 'NiveisDeAcesso' }).exists()).toBe(true)
    expect(montarTopico(guia).findComponent({ name: 'NiveisDeAcesso' }).exists()).toBe(false)
  })

  it('o botão Abrir leva o nome da tela e some para quem não pode abri-la', async () => {
    expect((await montar({ aberto: true })).get('.topico__abrir').text()).toBe('Abrir a tela Registrar lote')

    podeAbrir.mockReturnValueOnce(false)
    expect((await montar({ aberto: true })).find('.topico__abrir').exists()).toBe(false)
  })
})
