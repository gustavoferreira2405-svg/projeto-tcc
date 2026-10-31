import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import { etiquetasApi } from '@/api/etiquetas'
import ImprimirEtiquetas from '@/components/etiquetas/ImprimirEtiquetas.vue'
import AcoesDaLinha from '@/components/ui/AcoesDaLinha.vue'
import { salvarArquivo } from '@/composables/useDownload'

vi.mock('@/api/etiquetas', () => ({
  etiquetasApi: { folha: vi.fn(), imprimir: vi.fn() },
}))

vi.mock('@/composables/useDownload', async (original) => ({
  ...(await original()),
  salvarArquivo: vi.fn(),
}))

const modelo = {
  colunas: 3,
  linhas: 7,
  etiquetas_por_folha: 21,
  etiquetas_maximas: 420,
  etiqueta: { largura_mm: 63.5, altura_mm: 38.1 },
}

const registros = [
  { id: 11, codigo: 'ENT-20260912-003', nome: 'Manga Tommy Atkins' },
  { id: 12, codigo: 'ENT-20260912-004', nome: 'Ácido cítrico' },
]

let montados = []

async function abrir(props = {}) {
  const dialogo = mount(ImprimirEtiquetas, {
    attachTo: document.body,
    props: { aberto: true, tipo: 'recebimentos', registros, ...props },
    global: { stubs: { teleport: true } },
  })
  montados.push(dialogo)
  await flushPromises()
  return dialogo
}

const copias = (dialogo) => dialogo.findAll('input[type="number"]')
const etiqueta = (dialogo, numero, linha, coluna) =>
  dialogo.get(`input[aria-label="Etiqueta ${numero}, linha ${linha}, coluna ${coluna}"]`)
const botaoGerar = (dialogo) => dialogo.findAll('button').find((botao) => botao.text() === 'Gerar PDF')
const resumo = (dialogo) => dialogo.get('.resumo').text().replace(/\s+/g, ' ')

beforeEach(() => {
  setActivePinia(createPinia())
  etiquetasApi.folha.mockResolvedValue(modelo)
  etiquetasApi.imprimir.mockResolvedValue(new Blob(['%PDF-1.7']))
})

afterEach(() => {
  montados.forEach((montado) => montado.unmount())
  montados = []
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('ImprimirEtiquetas', () => {
  it('monta o pedido com as cópias de cada registro e a primeira etiqueta', async () => {
    const dialogo = await abrir()
    const [primeira, segunda] = copias(dialogo)

    await primeira.setValue(3)
    await segunda.setValue(2)
    await etiqueta(dialogo, 5, 2, 2).setValue(true)
    await dialogo.get('form').trigger('submit')
    await flushPromises()

    expect(etiquetasApi.imprimir).toHaveBeenCalledWith(
      'recebimentos',
      [
        { id: 11, copias: 3 },
        { id: 12, copias: 2 },
      ],
      5,
    )
    expect(salvarArquivo).toHaveBeenCalledWith(expect.any(Blob), 'etiquetas-de-2-recebimentos.pdf')
    expect(dialogo.emitted('fechar')).toHaveLength(1)
  })

  it('usa o código no nome do arquivo quando é um registro só', async () => {
    const dialogo = await abrir({ tipo: 'lotes', registros: [{ id: 3, codigo: 'PAC-20260617-001', nome: 'Polpa de Acerola' }] })

    await dialogo.get('form').trigger('submit')
    await flushPromises()

    expect(etiquetasApi.imprimir).toHaveBeenCalledWith('lotes', [{ id: 3, copias: 1 }], 1)
    expect(salvarArquivo).toHaveBeenCalledWith(expect.any(Blob), 'etiquetas-PAC-20260617-001.pdf')
  })

  it('desenha a folha com as colunas e linhas do servidor', async () => {
    etiquetasApi.folha.mockResolvedValue({ ...modelo, colunas: 2, linhas: 4, etiquetas_por_folha: 8 })
    const dialogo = await abrir()

    expect(dialogo.findAll('input[type="radio"]')).toHaveLength(8)
    expect(etiqueta(dialogo, 3, 2, 1).exists()).toBe(true)
    expect(etiqueta(dialogo, 8, 4, 2).exists()).toBe(true)
    expect(dialogo.get('.folha__grade').attributes('style')).toContain('repeat(2, minmax(0, 1fr))')
  })

  it('mostra o total de etiquetas e de folhas enquanto a pessoa escolhe', async () => {
    const dialogo = await abrir({ registros: registros.slice(0, 1) })

    expect(resumo(dialogo)).toContain('1 etiqueta em 1 folha, começando na etiqueta 1')

    await copias(dialogo)[0].setValue(25)
    expect(resumo(dialogo)).toContain('25 etiquetas em 2 folhas')

    await etiqueta(dialogo, 21, 7, 3).setValue(true)
    expect(resumo(dialogo)).toContain('25 etiquetas em 3 folhas, começando na etiqueta 21')
    expect(etiqueta(dialogo, 20, 7, 2).element.closest('label').classList).toContain('folha__etiqueta--usada')
    expect(etiqueta(dialogo, 21, 7, 3).element.closest('label').classList).toContain('folha__etiqueta--impressa')
  })

  it('avisa antes de enviar quando passa do limite de etiquetas', async () => {
    const dialogo = await abrir()
    const [primeira, segunda] = copias(dialogo)

    await primeira.setValue(400)
    await segunda.setValue(21)

    expect(dialogo.get('.alerta--atencao').text().replace(/\s+/g, ' ')).toBe(
      'Atenção. Cada impressão pode ter até 420 etiquetas. Você pediu 421. Diminua as cópias ou imprima em duas vezes.',
    )
    expect(botaoGerar(dialogo).attributes('disabled')).toBeDefined()

    await dialogo.get('form').trigger('submit')
    await flushPromises()
    expect(etiquetasApi.imprimir).not.toHaveBeenCalled()

    await segunda.setValue(20)
    expect(dialogo.find('.alerta--atencao').exists()).toBe(false)
    expect(botaoGerar(dialogo).attributes('disabled')).toBeUndefined()
  })

  it('não envia com cópia vazia e aponta a linha', async () => {
    const dialogo = await abrir()

    await copias(dialogo)[1].setValue('')
    await dialogo.get('form').trigger('submit')
    await flushPromises()

    expect(etiquetasApi.imprimir).not.toHaveBeenCalled()
    expect(dialogo.get('[role="alert"]').text()).toBe('Informe pelo menos uma cópia em cada linha.')
    expect(copias(dialogo)[1].attributes('aria-invalid')).toBe('true')
    expect(document.activeElement).toBe(copias(dialogo)[1].element)
  })

  it('mostra a recusa do servidor no próprio diálogo', async () => {
    etiquetasApi.imprimir.mockRejectedValue({
      response: { data: new Blob([JSON.stringify({ message: 'Recebimento não encontrado nesta empresa.' })]) },
    })
    const dialogo = await abrir()

    await dialogo.get('form').trigger('submit')
    await flushPromises()

    expect(dialogo.get('[role="alert"]').text()).toBe('Recebimento não encontrado nesta empresa.')
    expect(dialogo.emitted('fechar')).toBeUndefined()
  })
})

describe('Imprimir etiqueta nas ações da linha', () => {
  function linha(props) {
    const acoes = mount(AcoesDaLinha, {
      props: { rotulo: 'recebimento ENT-20260912-003', ...props },
      global: { stubs: { teleport: true, RouterLink: true } },
    })
    montados.push(acoes)
    return acoes
  }

  it('aparece com acoes.etiqueta e o nome completo para leitor de tela', async () => {
    const acoes = linha({
      acoes: { editar: true, excluir: true, etiqueta: true },
      rotuloEtiqueta: 'Imprimir etiqueta do recebimento ENT-20260912-003',
    })

    const botao = acoes.get('button[aria-label="Imprimir etiqueta do recebimento ENT-20260912-003"]')
    await botao.trigger('click')

    expect(acoes.emitted('etiqueta')).toHaveLength(1)
    const rotulos = acoes.findAll('.acoes-linha__botoes button').map((b) => b.attributes('aria-label'))
    expect(rotulos.at(-1)).toBe('Excluir recebimento ENT-20260912-003')
    expect(rotulos.at(-2)).toBe('Imprimir etiqueta do recebimento ENT-20260912-003')
  })

  it('some sem acoes.etiqueta ou quando a tela não pede a ação', () => {
    const semPermissao = linha({
      acoes: { editar: true, etiqueta: false },
      rotuloEtiqueta: 'Imprimir etiqueta do recebimento ENT-20260912-003',
    })
    const semPedido = linha({ acoes: { editar: true, etiqueta: true } })

    expect(semPermissao.find('button[aria-label^="Imprimir etiqueta"]').exists()).toBe(false)
    expect(semPedido.find('button[aria-label^="Imprimir etiqueta"]').exists()).toBe(false)
  })
})
