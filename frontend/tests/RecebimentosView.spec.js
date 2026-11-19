import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/estoque', () => ({
  recebimentosApi: { listar: vi.fn(), obter: vi.fn(), criar: vi.fn(), atualizar: vi.fn(), excluir: vi.fn() },
}))

vi.mock('@/api/busca', async (original) => {
  const vazio = () => async () => ({ opcoes: [], total: 0, vencidos: 0, nota: '' })
  return { ...(await original()), buscarMateriasPrimas: vazio, buscarFornecedores: vazio }
})

import { recebimentosApi } from '@/api/estoque'
import { useAuthStore } from '@/stores/auth'
import RecebimentosView from '@/views/estoque/RecebimentosView.vue'

const goiaba = {
  id: 7,
  codigo: 'ENT-20261116-001',
  materia_prima_id: 3,
  materia_prima: { id: 3, nome: 'Goiaba in natura', unidade_medida: 'kg' },
  numero_lote: 'GO-1611',
  fornecedor_id: null,
  fornecedor: null,
  procedencia: 'Vale do Açu',
  documento_fiscal: null,
  quantidade_recebida: '600.0000',
  custo_unitario: '2.2000',
  data_recebimento: '2026-11-16',
  data_validade: '2026-12-26',
  observacoes: null,
  acoes: { editar: true, excluir: true },
}

let tela

async function abrir(caminho, permissoes) {
  useAuthStore().usuario = { permissoes }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/recebimentos', name: 'recebimentos', component: RecebimentosView }],
  })
  router.push(caminho)
  await router.isReady()
  tela = mount(RecebimentosView, {
    attachTo: document.body,
    global: { plugins: [router], stubs: { RouterLink: true, teleport: true, ImprimirEtiquetas: true } },
  })
  await flushPromises()
}

function campo(inicioDoRotulo) {
  const rotulo = tela.findAll('label.campo__rotulo').find((r) => r.text().startsWith(inicioDoRotulo))
  return rotulo ? tela.get(`#${rotulo.attributes('for')}`) : null
}

const total = () => tela.find('.total-da-entrada')
const texto = (elemento) => elemento.text().replace(/\s+/g, ' ')

beforeEach(() => {
  setActivePinia(createPinia())
  recebimentosApi.listar.mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } })
  recebimentosApi.obter.mockResolvedValue(goiaba)
})

afterEach(() => {
  tela?.unmount()
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('formulário do recebimento', () => {
  it('sem matéria-prima, o preço fica por unidade, e o total aparece com a quantidade e o preço', async () => {
    await abrir('/recebimentos?novo=1', ['entradas.registrar'])

    expect(campo('Preço pago por unidade (R$)')).not.toBeNull()
    expect(total().exists()).toBe(false)

    await campo('Quantidade recebida').setValue('500')
    expect(total().exists()).toBe(false)

    await campo('Preço pago por unidade (R$)').setValue('2.5')
    expect(texto(total())).toBe('Total desta entrada: R$ 1.250,00')
  })

  it('com a matéria-prima, o rótulo do preço diz a unidade dela', async () => {
    await abrir('/recebimentos?editar=7', ['entradas.registrar', 'entradas.corrigir', 'custos.ver'])

    expect(campo('Preço pago por unidade (R$)')).toBeNull()
    expect(campo('Preço pago por kg (R$)').element.value).toBe('2.2000')
    expect(texto(total())).toBe('Total desta entrada: R$ 1.320,00')
  })

  it('a conferência aparece no formulário, e o botão confirma com os códigos', async () => {
    if (!Element.prototype.scrollIntoView) Element.prototype.scrollIntoView = () => {}
    const aviso = {
      codigo: 'quantidade_alta',
      campo: 'quantidade_recebida',
      mensagem: 'A quantidade, 50.000 kg, é cerca de 83 vezes o que costuma chegar de Goiaba in natura, perto de 600 kg.',
    }
    recebimentosApi.criar
      .mockRejectedValueOnce(
        Object.assign(new Error('422'), {
          response: { status: 422, data: { message: 'Confira os valores antes de salvar.', motivo: 'conferir_valores', avisos: [aviso] } },
        }),
      )
      .mockResolvedValueOnce({ ...goiaba, id: 8 })
    await abrir('/recebimentos?novo=1', ['entradas.registrar'])

    await campo('Quantidade recebida').setValue('50000')
    await tela.get('#form-recebimento').trigger('submit')
    await flushPromises()

    const quadro = tela.get('.conferencia')
    expect(texto(quadro)).toContain('Confira antes de salvar')
    expect(texto(quadro)).toContain(aviso.mensagem)
    expect(texto(quadro.get('.conferencia__link'))).toBe('Ir para Quantidade recebida')
    expect(campo('Quantidade recebida').attributes('aria-invalid')).toBe('false')
    expect(tela.get('button[form="form-recebimento"]').text()).toBe('Está certo, salvar')

    await tela.get('#form-recebimento').trigger('submit')
    await flushPromises()

    expect(recebimentosApi.criar).toHaveBeenLastCalledWith(
      expect.objectContaining({ quantidade_recebida: '50000', avisos_confirmados: ['quantidade_alta'] }),
    )
  })

  it('na correção de quem não vê custos, não há preço nem total', async () => {
    await abrir('/recebimentos?editar=7', ['entradas.registrar', 'entradas.corrigir_proprios'])

    expect(campo('Preço pago por')).toBeNull()
    expect(total().exists()).toBe(false)
  })
})
