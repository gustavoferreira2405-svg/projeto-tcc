import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('@/api/rastreabilidade', () => ({
  rastreabilidadeApi: { pdfDoPeriodo: vi.fn() },
}))

vi.mock('@/api/busca', async (original) => {
  const vazio = () => async () => ({ opcoes: [], total: 0, vencidos: 0, nota: '' })
  return { ...(await original()), buscarProdutos: vazio }
})

vi.mock('@/composables/useDownload', async (original) => ({
  ...(await original()),
  salvarArquivo: vi.fn(),
}))

import { rastreabilidadeApi } from '@/api/rastreabilidade'
import RelatorioDoPeriodo from '@/components/rastreabilidade/RelatorioDoPeriodo.vue'
import { salvarArquivo } from '@/composables/useDownload'
import { intervaloDoPeriodo } from '@/composables/usePeriodoDoRelatorio'

let tela

function campo(inicioDoRotulo) {
  const rotulo = tela.findAll('label.campo__rotulo').find((r) => r.text().startsWith(inicioDoRotulo))
  return rotulo ? tela.get(`#${rotulo.attributes('for')}`) : null
}

const botaoGerar = () => tela.findAll('button').find((botao) => botao.text() === 'Gerar PDF')

async function gerar() {
  await tela.get('form').trigger('submit')
  await flushPromises()
}

beforeEach(() => {
  vi.useFakeTimers({ toFake: ['Date'] })
  vi.setSystemTime(new Date('2026-11-22T15:00:00Z'))
  setActivePinia(createPinia())
  rastreabilidadeApi.pdfDoPeriodo.mockReset().mockResolvedValue(new Blob(['%PDF-1.7']))
  salvarArquivo.mockReset()
  tela = mount(RelatorioDoPeriodo, { attachTo: document.body })
})

afterEach(() => {
  tela.unmount()
  vi.useRealTimers()
  document.body.innerHTML = ''
})

describe('Relatório do período', () => {
  it('abre em "Este mês", do dia 1º até hoje, e baixa o PDF com o período no nome', async () => {
    expect(campo('Período').element.value).toBe('mes')
    expect(tela.text()).toContain('De 01/11/2026 a 22/11/2026')
    expect(campo('De')).toBeNull()

    await gerar()

    expect(rastreabilidadeApi.pdfDoPeriodo).toHaveBeenCalledWith({
      data_inicio: '2026-11-01',
      data_fim: '2026-11-22',
      produto_id: undefined,
    })
    expect(salvarArquivo).toHaveBeenCalledWith(expect.any(Blob), 'rastreabilidade-2026-11-01-a-2026-11-22.pdf')
  })

  it('"Mês passado" manda o mês anterior inteiro', async () => {
    await campo('Período').setValue('mes_passado')
    await gerar()

    expect(rastreabilidadeApi.pdfDoPeriodo).toHaveBeenCalledWith(
      expect.objectContaining({ data_inicio: '2026-10-01', data_fim: '2026-10-31' }),
    )
  })

  it('"Outro período" mostra De e Até e não gera sem as duas datas', async () => {
    await campo('Período').setValue('outro')

    expect(campo('De')).not.toBeNull()
    expect(campo('Até')).not.toBeNull()

    await gerar()
    expect(rastreabilidadeApi.pdfDoPeriodo).not.toHaveBeenCalled()
    expect(tela.get('[role="alert"]').text()).toBe('Preencha as duas datas do período, em De e Até.')

    await campo('De').setValue('2026-09-01')
    await campo('Até').setValue('2026-09-15')
    await gerar()

    expect(rastreabilidadeApi.pdfDoPeriodo).toHaveBeenCalledWith(
      expect.objectContaining({ data_inicio: '2026-09-01', data_fim: '2026-09-15' }),
    )
  })

  it('mostra a recusa do servidor, como o pedido de um período menor', async () => {
    const mensagem = 'O relatório sai com até 300 lotes, e o período escolhido tem 301. Escolha um período menor.'
    rastreabilidadeApi.pdfDoPeriodo.mockRejectedValue({
      response: { status: 422, data: new Blob([JSON.stringify({ message: mensagem })], { type: 'application/json' }) },
    })

    await gerar()

    expect(tela.get('[role="alert"]').text()).toBe(mensagem)
    expect(salvarArquivo).not.toHaveBeenCalled()
    expect(botaoGerar().attributes('disabled')).toBeUndefined()
  })
})

describe('datas de cada período', () => {
  it('a semana começa na segunda-feira', () => {
    expect(intervaloDoPeriodo('semana', '2026-11-22')).toEqual({ data_inicio: '2026-11-16', data_fim: '2026-11-22' })
    expect(intervaloDoPeriodo('semana', '2026-11-16')).toEqual({ data_inicio: '2026-11-16', data_fim: '2026-11-16' })
  })

  it('em janeiro, o mês passado é dezembro do ano anterior', () => {
    expect(intervaloDoPeriodo('mes_passado', '2027-01-10')).toEqual({ data_inicio: '2026-12-01', data_fim: '2026-12-31' })
  })

  it('"Hoje" é o próprio dia e "Outro período" não tem datas prontas', () => {
    expect(intervaloDoPeriodo('hoje', '2026-11-22')).toEqual({ data_inicio: '2026-11-22', data_fim: '2026-11-22' })
    expect(intervaloDoPeriodo('outro', '2026-11-22')).toBeNull()
  })
})
