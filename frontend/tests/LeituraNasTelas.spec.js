import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'

import { rastreabilidadeApi } from '@/api/rastreabilidade'
import { hoje } from '@/limites'
import FormExpedicaoView from '@/views/expedicoes/FormExpedicaoView.vue'
import FormLoteView from '@/views/lotes/FormLoteView.vue'
import RastreabilidadeView from '@/views/rastreabilidade/RastreabilidadeView.vue'

vi.mock('@/components/etiquetas/LerEtiqueta.vue', () => ({
  __esModule: true,
  default: {
    name: 'LerEtiqueta',
    props: ['uso', 'data', 'loteId', 'expedicaoId', 'incluidos'],
    emits: ['lido'],
    render: () => h('button', { type: 'button', class: 'ler-etiqueta' }, 'Ler etiqueta'),
  },
}))

vi.mock('@/api/busca', async (original) => {
  const vazio = () => async () => ({ opcoes: [], total: 0, vencidos: 0, nota: '' })
  return {
    ...(await original()),
    buscarProdutos: vazio,
    buscarRecebimentos: vazio,
    buscarLotes: vazio,
    buscarClientes: vazio,
    buscarMateriasPrimas: vazio,
    buscarFornecedores: vazio,
  }
})

vi.mock('@/api/rastreabilidade', () => ({
  rastreabilidadeApi: { montante: vi.fn(), jusante: vi.fn(), busca: vi.fn(), cliente: vi.fn(), pdfDoLote: vi.fn() },
}))

const manga = {
  id: 7,
  codigo: 'ENT-20260912-003',
  numero_lote: 'MA-001',
  materia_prima: { id: 3, nome: 'Manga Tommy', unidade_medida: 'kg' },
  fornecedor: { id: 2, nome: 'Cooperativa do Vale' },
  procedencia: 'Petrolina',
  data_recebimento: '2026-09-12',
  data_validade: '2026-12-31',
  saldo: '70.0000',
}

const acido = { ...manga, id: 8, codigo: 'ENT-20260912-004', numero_lote: 'AC-01', materia_prima: { id: 4, nome: 'Ácido cítrico', unidade_medida: 'kg' } }

const lote = {
  id: 9,
  codigo_lote: 'PAC-20260617-001',
  produto: { id: 1, nome: 'Polpa de Acerola' },
  unidade_medida: 'kg',
  data_fabricacao: '2026-06-17',
  data_validade: '2026-12-17',
  saldo: '60.0000',
}

let montadas = []

async function montarTela(tela, caminho) {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/lotes/novo', component: FormLoteView },
      { path: '/expedicoes/nova', component: FormExpedicaoView },
      { path: '/rastreabilidade', component: RastreabilidadeView },
    ],
  })
  router.push(caminho)
  await router.isReady()

  const montada = mount(tela, {
    attachTo: document.body,
    global: {
      plugins: [router],
      stubs: { RouterLink: true, teleport: true, CadeiaMontante: true, ListaJusante: true, BotaoPdfDoLote: true },
    },
  })
  montadas.push(montada)
  await flushPromises()
  return { montada, router, leitura: montada.findComponent({ name: 'LerEtiqueta' }) }
}

const valorDoCampo = (montada, seletor) => montada.get(`${seletor} input[role="combobox"]`).element.value

beforeEach(() => {
  setActivePinia(createPinia())
  vi.spyOn(console, 'warn').mockImplementation(() => {})
})

afterEach(() => {
  montadas.forEach((montada) => montada.unmount())
  montadas = []
  document.body.innerHTML = ''
  vi.restoreAllMocks()
  vi.clearAllMocks()
})

describe('leitura de etiqueta nas telas', () => {
  it('registro do lote: preenche a primeira linha vazia, depois uma nova, e põe o foco na quantidade', async () => {
    const { montada, leitura } = await montarTela(FormLoteView, '/lotes/novo')

    expect(leitura.props()).toMatchObject({ uso: 'lote', data: hoje(), loteId: null, incluidos: [] })

    leitura.vm.$emit('lido', { tipo: 'recebimento', registro: manga })
    await flushPromises()

    expect(valorDoCampo(montada, '[data-linha="0"]')).toContain('ENT-20260912-003')
    expect(document.activeElement).toBe(montada.get('[data-linha="0"] input[type="number"]').element)
    expect(leitura.props('incluidos')).toEqual([7])

    leitura.vm.$emit('lido', { tipo: 'recebimento', registro: acido })
    await flushPromises()

    expect(montada.findAll('[data-linha]')).toHaveLength(2)
    expect(valorDoCampo(montada, '[data-linha="1"]')).toContain('ENT-20260912-004')
    expect(document.activeElement).toBe(montada.get('[data-linha="1"] input[type="number"]').element)
    expect(leitura.props('incluidos')).toEqual([7, 8])
  })

  it('expedição: acrescenta o lote lido e põe o foco na quantidade', async () => {
    const { montada, leitura } = await montarTela(FormExpedicaoView, '/expedicoes/nova')

    expect(leitura.props()).toMatchObject({ uso: 'expedicao', data: hoje(), expedicaoId: null, incluidos: [] })

    leitura.vm.$emit('lido', { tipo: 'lote', registro: lote })
    await flushPromises()

    const linha = montada.get('[data-item]')
    expect(valorDoCampo(linha, '')).toContain('PAC-20260617-001')
    expect(document.activeElement).toBe(linha.get('.linha__quantidade input').element)
    expect(leitura.props('incluidos')).toEqual([9])
  })

  it('rastreabilidade: a etiqueta do lote abre de onde veio e a do recebimento abre o recall', async () => {
    rastreabilidadeApi.montante.mockResolvedValue({ lote: { codigo_lote: 'PAC-20260617-001' } })
    rastreabilidadeApi.jusante.mockResolvedValue({ lote_mp: 'MA-001' })
    const { router, leitura } = await montarTela(RastreabilidadeView, '/rastreabilidade')

    expect(leitura.props('uso')).toBe('rastreabilidade')

    leitura.vm.$emit('lido', { tipo: 'lote', registro: lote })
    await flushPromises()

    expect(rastreabilidadeApi.montante).toHaveBeenCalledWith('PAC-20260617-001')
    expect(router.currentRoute.value.query).toMatchObject({ modo: 'montante', codigo: 'PAC-20260617-001' })

    leitura.vm.$emit('lido', { tipo: 'recebimento', registro: manga })
    await flushPromises()

    expect(rastreabilidadeApi.jusante).toHaveBeenCalledWith(3, 'MA-001')
    expect(router.currentRoute.value.query).toMatchObject({ modo: 'jusante', lote_mp: 'MA-001' })
  })
})
