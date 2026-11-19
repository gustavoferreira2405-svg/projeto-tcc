import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h, nextTick } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/components/etiquetas/LerEtiqueta.vue', () => ({
  __esModule: true,
  default: { name: 'LerEtiqueta', render: () => h('span') },
}))

vi.mock('@/api/busca', async (original) => {
  const vazio = () => async () => ({ opcoes: [], total: 0, vencidos: 0, nota: '' })
  return { ...(await original()), buscarProdutos: vazio, buscarRecebimentos: vazio }
})

vi.mock('@/api/lotes', () => ({
  lotesApi: { criar: vi.fn(), atualizar: vi.fn(), obter: vi.fn(), proximoCodigo: vi.fn() },
}))

import { lotesApi } from '@/api/lotes'
import ConferenciaDeValores from '@/components/ui/ConferenciaDeValores.vue'
import FormLoteView from '@/views/lotes/FormLoteView.vue'

const avisos = [
  {
    codigo: 'quantidade_alta',
    campo: 'quantidade_recebida',
    mensagem: 'A quantidade, 50.000 kg, é cerca de 83 vezes o que costuma chegar de Goiaba in natura, perto de 600 kg. Confira se a unidade é kg.',
  },
  {
    codigo: 'preco_alto',
    campo: 'custo_unitario',
    mensagem: 'O preço está muito acima do que costuma ser pago por Goiaba in natura. Confira se digitou o preço por kg, e não o total da nota.',
  },
]

const rendimentoAlto = {
  codigo: 'rendimento_alto',
  campo: 'quantidade_produzida',
  mensagem: 'O rendimento, 597%, é cerca de 10 vezes o de costume para Polpa de Manga, perto de 61%.',
}

const conferirValores = (lista) =>
  Object.assign(new Error('422'), {
    response: { status: 422, data: { message: 'Confira os valores antes de salvar.', motivo: 'conferir_valores', avisos: lista } },
  })

let montadas = []

function montar(componente, opcoes) {
  const montada = mount(componente, { attachTo: document.body, ...opcoes })
  montadas.push(montada)
  return montada
}

const texto = (elemento) => elemento.text().replace(/\s+/g, ' ')

beforeEach(() => {
  setActivePinia(createPinia())
  if (!Element.prototype.scrollIntoView) Element.prototype.scrollIntoView = () => {}
  document.body.insertAdjacentHTML(
    'beforeend',
    `<form id="form-teste">
      <div class="campo" data-campo="quantidade_recebida"><label for="q">Quantidade recebida (kg)</label><input id="q" /></div>
      <div class="campo" data-campo="custo_unitario"><label for="p">Preço pago por kg (R$)</label><input id="p" /></div>
    </form>`,
  )
})

afterEach(() => {
  montadas.forEach((montada) => montada.unmount())
  montadas = []
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('quadro da conferência de valores', () => {
  it('mostra cada aviso como veio da API, põe o foco no título e não marca nenhum campo como inválido', async () => {
    const quadro = montar(ConferenciaDeValores, { props: { avisos, seletor: '#form-teste', acao: 'Está certo, salvar' } })
    await flushPromises()

    expect(quadro.get('.conferencia__titulo').text()).toBe('Confira antes de salvar')
    expect(quadro.findAll('.conferencia__aviso p').map((p) => p.text())).toEqual(avisos.map((aviso) => aviso.mensagem))
    expect(texto(quadro.get('.conferencia__fim'))).toBe('Se os valores estão certos, use Está certo, salvar.')
    expect(document.activeElement).toBe(quadro.get('.conferencia__titulo').element)
    expect(document.querySelectorAll('[aria-invalid="true"]')).toHaveLength(0)
  })

  it('o link de cada aviso leva ao campo certo', async () => {
    const quadro = montar(ConferenciaDeValores, { props: { avisos, seletor: '#form-teste', acao: 'Está certo, salvar' } })
    await flushPromises()

    const links = quadro.findAll('.conferencia__link')
    expect(links.map((link) => link.text())).toEqual(['Ir para Quantidade recebida (kg)', 'Ir para Preço pago por kg (R$)'])

    await links[1].trigger('click')
    expect(document.activeElement).toBe(document.getElementById('p'))

    await links[0].trigger('click')
    expect(document.activeElement).toBe(document.getElementById('q'))
  })

  it('no lote, o botão diz "Está certo, registrar" e confirma com os códigos', async () => {
    lotesApi.criar
      .mockRejectedValueOnce(conferirValores([rendimentoAlto]))
      .mockResolvedValueOnce({ id: 3, codigo_lote: 'PMA-20261119-001' })
    const router = createRouter({
      history: createMemoryHistory(),
      routes: [
        { path: '/lotes', name: 'lotes', component: { render: () => null } },
        { path: '/lotes/novo', name: 'lotes.novo', component: FormLoteView },
        { path: '/lotes/:id', name: 'lotes.detalhe', component: { render: () => null } },
      ],
    })
    router.push('/lotes/novo')
    await router.isReady()
    const tela = montar(FormLoteView, { global: { plugins: [router], stubs: { RouterLink: true } } })
    await flushPromises()

    await tela.get('#form-lote').trigger('submit')
    await flushPromises()

    expect(texto(tela.get('.conferencia'))).toContain('O rendimento, 597%')
    const botao = tela.get('#form-lote button[type="submit"]')
    expect(botao.text()).toBe('Está certo, registrar')
    expect(tela.find('.resumo-erros').exists()).toBe(false)

    await tela.get('#form-lote').trigger('submit')
    await flushPromises()

    expect(lotesApi.criar).toHaveBeenLastCalledWith(expect.objectContaining({ avisos_confirmados: ['rendimento_alto'] }))
    await nextTick()
    expect(router.currentRoute.value.name).toBe('lotes.detalhe')
  })
})
