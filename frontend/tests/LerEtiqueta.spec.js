import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h } from 'vue'

import { etiquetasApi } from '@/api/etiquetas'
import LerEtiqueta from '@/components/etiquetas/LerEtiqueta.vue'
import { useAuthStore } from '@/stores/auth'

vi.mock('@/api/etiquetas', () => ({
  etiquetasApi: { ler: vi.fn(), folha: vi.fn(), imprimir: vi.fn() },
}))

vi.mock('@/components/etiquetas/CameraDeLeitura.vue', () => ({
  __esModule: true,
  default: {
    name: 'CameraDeLeitura',
    props: ['pausada'],
    emits: ['lido', 'erro', 'ligada'],
    render: () => h('div', { class: 'camera-simulada' }),
  },
}))

const recebimento = { id: 7, codigo: 'ENT-20260912-003', numero_lote: 'MA-001' }
const lote = { id: 9, codigo_lote: 'PAC-20260617-001' }

let montados = []
let permissaoDaCamera = 'granted'

function definirConexaoSegura(segura) {
  Object.defineProperty(window, 'isSecureContext', { value: segura, configurable: true })
}

async function montar(props = {}, permissoes = ['etiquetas.ler']) {
  useAuthStore().usuario = { permissoes, empresa: { id: 1 } }
  const leitura = mount(LerEtiqueta, {
    attachTo: document.body,
    props: { uso: 'lote', data: '2026-10-30', ...props },
    global: { stubs: { teleport: true } },
  })
  montados.push(leitura)
  await flushPromises()
  return leitura
}

async function abrir(leitura) {
  await leitura.get('button.ler-etiqueta').trigger('click')
  await flushPromises()
}

const camera = (leitura) => leitura.findComponent({ name: 'CameraDeLeitura' })
const aviso = (leitura) => leitura.find('[role="alert"]')

async function digitar(leitura, texto) {
  await leitura.get('input[type="text"]').setValue(texto)
  await leitura.get('form.digitar').trigger('submit')
  await flushPromises()
}

beforeEach(() => {
  setActivePinia(createPinia())
  definirConexaoSegura(true)
  permissaoDaCamera = 'granted'
  Object.defineProperty(navigator, 'permissions', {
    value: { query: vi.fn(async () => ({ state: permissaoDaCamera })) },
    configurable: true,
  })
})

afterEach(() => {
  montados.forEach((montado) => montado.unmount())
  montados = []
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('LerEtiqueta', () => {
  it('leitura certa pela câmera manda a data da tela, emite lido e fecha', async () => {
    etiquetasApi.ler.mockResolvedValue({ tipo: 'recebimento', registro: recebimento })
    const leitura = await montar({ loteId: 5 })
    await abrir(leitura)

    camera(leitura).vm.$emit('lido', 'GPROD1:1:ENT-20260912-003')
    await flushPromises()

    expect(etiquetasApi.ler).toHaveBeenCalledWith({
      conteudo: 'GPROD1:1:ENT-20260912-003',
      uso: 'lote',
      data: '2026-10-30',
      lote_id: 5,
    })
    expect(leitura.emitted('lido')).toEqual([[{ tipo: 'recebimento', registro: recebimento }]])
    expect(leitura.find('[role="dialog"]').exists()).toBe(false)
    expect(camera(leitura).exists()).toBe(false)
  })

  it('recusa na própria tela o QR Code de fora e a etiqueta de outra empresa, e volta a ler', async () => {
    const leitura = await montar()
    await abrir(leitura)

    camera(leitura).vm.$emit('lido', 'https://www.sefaz.rs.gov.br/NFCE/NFCE-COM.aspx?p=4326')
    await flushPromises()
    expect(aviso(leitura).text()).toBe('Este QR Code não é uma etiqueta do sistema.')
    expect(camera(leitura).props('pausada')).toBe(false)

    camera(leitura).vm.$emit('lido', 'GPROD1:2:ENT-20260912-003')
    await flushPromises()
    expect(aviso(leitura).text()).toBe('Etiqueta não encontrada nesta empresa.')
    expect(etiquetasApi.ler).not.toHaveBeenCalled()
  })

  it('código digitado fora do formato tem mensagem própria', async () => {
    const leitura = await montar()
    await abrir(leitura)

    await digitar(leitura, 'ENT-2026')

    expect(aviso(leitura).text()).toBe('Código não reconhecido. Confira o código impresso embaixo do QR Code.')
    expect(etiquetasApi.ler).not.toHaveBeenCalled()
    expect(document.activeElement).toBe(leitura.get('input[type="text"]').element)
  })

  it('digitar o código funciona, sem hífen e em minúsculas', async () => {
    etiquetasApi.ler.mockResolvedValue({ tipo: 'lote', registro: lote })
    const leitura = await montar({ uso: 'rastreabilidade', data: '' })
    await abrir(leitura)

    await digitar(leitura, ' pac20260617001 ')

    expect(etiquetasApi.ler).toHaveBeenCalledWith({ conteudo: 'pac20260617001', uso: 'rastreabilidade' })
    expect(leitura.emitted('lido')).toEqual([[{ tipo: 'lote', registro: lote }]])
  })

  it('mostra o motivo do servidor e volta a ler', async () => {
    etiquetasApi.ler.mockRejectedValue({
      response: { status: 422, data: { message: 'O recebimento ENT-20260912-003 está sem saldo.', motivo: 'sem_saldo' } },
    })
    const leitura = await montar()
    await abrir(leitura)

    camera(leitura).vm.$emit('lido', 'GPROD1:1:ENT-20260912-003')
    await flushPromises()

    expect(aviso(leitura).text()).toBe('O recebimento ENT-20260912-003 está sem saldo.')
    expect(camera(leitura).props('pausada')).toBe(false)
    expect(leitura.emitted('lido')).toBeUndefined()

    camera(leitura).vm.$emit('lido', 'GPROD1:1:ENT-20260912-003')
    await flushPromises()
    expect(etiquetasApi.ler).toHaveBeenCalledTimes(1)
  })

  it('avisa quando o registro já está no formulário', async () => {
    etiquetasApi.ler.mockResolvedValue({ tipo: 'recebimento', registro: recebimento })
    const doLote = await montar({ incluidos: [7] })
    await abrir(doLote)
    await digitar(doLote, 'ENT-20260912-003')
    expect(aviso(doLote).text()).toBe('O recebimento ENT-20260912-003 já está neste lote.')
    expect(doLote.emitted('lido')).toBeUndefined()

    etiquetasApi.ler.mockResolvedValue({ tipo: 'lote', registro: lote })
    const daExpedicao = await montar({ uso: 'expedicao', data: '2026-10-30', incluidos: ['9'] })
    await abrir(daExpedicao)
    await digitar(daExpedicao, 'PAC-20260617-001')
    expect(aviso(daExpedicao).text()).toBe('O lote PAC-20260617-001 já está nesta expedição.')
  })

  it('a data da tela vai sempre na leitura', async () => {
    const leitura = await montar({ uso: 'expedicao', data: '' })
    await abrir(leitura)

    await digitar(leitura, 'PAC-20260617-001')

    expect(aviso(leitura).text()).toBe('Preencha a data da expedição antes de ler a etiqueta.')
    expect(etiquetasApi.ler).not.toHaveBeenCalled()
  })

  it('sem conexão segura abre direto na digitação', async () => {
    definirConexaoSegura(false)
    const leitura = await montar()
    await abrir(leitura)

    expect(leitura.text()).toContain('A câmera só funciona com conexão segura (HTTPS).')
    expect(leitura.find('button').text()).toContain('Ler etiqueta')
    expect(leitura.findAll('button').some((botao) => botao.text() === 'Ligar a câmera')).toBe(false)
    expect(camera(leitura).exists()).toBe(false)
    expect(document.activeElement).toBe(leitura.get('input[type="text"]').element)
  })

  it('avisa da permissão antes de ligar a câmera', async () => {
    permissaoDaCamera = 'prompt'
    const leitura = await montar()
    await abrir(leitura)

    expect(leitura.text()).toContain('o navegador pede permissão')
    expect(camera(leitura).exists()).toBe(false)

    await leitura.findAll('button').find((botao) => botao.text() === 'Ligar a câmera').trigger('click')
    await flushPromises()

    expect(camera(leitura).exists()).toBe(true)
  })

  it('erro da câmera aparece em português e oferece a digitação', async () => {
    const leitura = await montar()
    await abrir(leitura)

    camera(leitura).vm.$emit('erro', { name: 'NotAllowedError' })
    await flushPromises()

    expect(aviso(leitura).text()).toBe(
      'O navegador não deu permissão para usar a câmera. Para liberar, use o ícone ao lado do endereço, abra as permissões do site e permita a câmera. Enquanto isso, digite o código.',
    )
    expect(aviso(leitura).text()).not.toMatch(/cadeado|toque/i)
    expect(camera(leitura).exists()).toBe(false)
    expect(document.activeElement).toBe(leitura.get('input[type="text"]').element)
  })

  it('desliga a câmera ao fechar o diálogo', async () => {
    const leitura = await montar()
    await abrir(leitura)
    expect(camera(leitura).exists()).toBe(true)

    await leitura.get('button[aria-label="Fechar"]').trigger('click')
    await flushPromises()

    expect(camera(leitura).exists()).toBe(false)
  })

  it('o botão some sem a permissão etiquetas.ler', async () => {
    const leitura = await montar({}, [])

    expect(leitura.find('button.ler-etiqueta').exists()).toBe(false)
  })
})
