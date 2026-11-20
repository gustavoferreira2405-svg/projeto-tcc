import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/custos', () => ({
  custosApi: { comparativo: vi.fn() },
}))

vi.mock('@/api/busca', async (original) => {
  const vazio = () => async () => ({ opcoes: [], total: 0, vencidos: 0, nota: '' })
  return { ...(await original()), buscarProdutos: vazio }
})

import { custosApi } from '@/api/custos'
import CustosView from '@/views/custos/CustosView.vue'

let tela

const texto = (elemento) => elemento.text().replace(/\s+/g, ' ').trim()

function responder(emUso) {
  custosApi.comparativo.mockResolvedValue({
    data: [],
    meta: { current_page: 1, last_page: 1, total: 0 },
    resumo: { quantidade_lotes: 0, volume_produzido: '0.0000', custo_materia_prima: '0.00', custo_unitario_medio: null },
    por_produto: [],
    destaques: { em_uso: emUso, limite: 10 },
    filtros: [],
  })
}

async function abrirEEscolherEmDestaque() {
  const router = createRouter({ history: createMemoryHistory(), routes: [{ path: '/custos', name: 'custos', component: CustosView }] })
  router.push('/custos')
  await router.isReady()
  tela = mount(CustosView, { attachTo: document.body, global: { plugins: [router], stubs: { RouterLink: true, teleport: true } } })
  await flushPromises()

  const rotulo = tela.findAll('label.campo__rotulo').find((r) => r.text().startsWith('Produto'))
  await tela.get(`#${rotulo.attributes('for')}`).trigger('click')
  await flushPromises()
  await tela.findAll('[role="option"]').find((opcao) => opcao.text().includes('Em destaque')).trigger('click')
  await new Promise((resolver) => setTimeout(resolver, 400))
  await flushPromises()
}

beforeEach(() => setActivePinia(createPinia()))

afterEach(() => {
  tela?.unmount()
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('filtro "Em destaque" no custo de matéria-prima', () => {
  it('manda em_destaque=1 sem produto_id', async () => {
    responder(2)
    await abrirEEscolherEmDestaque()

    const pedido = custosApi.comparativo.mock.calls.at(-1)[0]
    expect(pedido).toMatchObject({ em_destaque: 1, page: 1 })
    expect(pedido.produto_id).toBeUndefined()
    expect(tela.text()).not.toContain('Nenhum produto em destaque')
  })

  it('sem nenhum produto marcado, diz como marcar no lugar das tabelas vazias', async () => {
    responder(0)
    await abrirEEscolherEmDestaque()

    expect(texto(tela.get('[role="status"].alerta--info'))).toBe(
      'Nenhum produto em destaque. Marque Destacar no painel no cadastro do produto.',
    )
    expect(tela.find('.regua').exists()).toBe(false)
    expect(tela.text()).not.toContain('Custo lote a lote')
  })
})
