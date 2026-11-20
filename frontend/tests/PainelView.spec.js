import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { h } from 'vue'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('vue-chartjs', () => ({
  Bar: { name: 'Bar', props: ['data', 'options'], render: () => h('canvas', { class: 'barras' }) },
  Line: { name: 'Line', props: ['data', 'options'], render: () => h('canvas', { class: 'linha' }) },
}))

vi.mock('@/api/painel', () => ({
  painelApi: { indicadores: vi.fn(), series: vi.fn(), comparativo: vi.fn(), arquivo: vi.fn() },
}))

vi.mock('@/api/busca', async (original) => {
  const vazio = () => async () => ({ opcoes: [], total: 0, vencidos: 0, nota: '' })
  return { ...(await original()), buscarProdutos: vazio }
})

import { painelApi } from '@/api/painel'
import { linhaDosOutros, regraDoComparativo } from '@/components/painel/textosDoComparativo'
import PainelView from '@/views/dashboard/PainelView.vue'

const indicadores = {
  data: {
    quantidade_lotes: 40,
    unidade_medida: 'kg',
    unidades_distintas: 1,
    volume_produzido: '4200.000',
    consumo_materia_prima: '8400.0000',
    materia_prima_principal: '8400.0000',
    rendimento_pct: '50.00',
    desperdicio_pct: '50.00',
    custo_materia_prima: '174930.00',
    custo_unitario_medio: '41.6500',
  },
}

function itens(quantidade, nome = 'Polpa') {
  return Array.from({ length: quantidade }, (_, i) => ({
    id: i + 1,
    rotulo: `${nome} ${String(i + 1).padStart(2, '0')}`,
    unidade_medida: 'kg',
    quantidade_lotes: 2,
    volume_produzido: '100.000',
    consumo_materia_prima: '200.0000',
    materia_prima_principal: '200.0000',
    rendimento_pct: '50.00',
    desperdicio_pct: '50.00',
    custo_materia_prima: `${11370 - i * 10}.00`,
    custo_unitario_medio: '4.5000',
  }))
}

const outros = {
  quantidade: 15,
  rotulo: 'Outros 15 produtos',
  unidade_medida: 'kg',
  unidades_misturadas: false,
  quantidade_lotes: 20,
  volume_produzido: '3200.000',
  consumo_materia_prima: '6400.0000',
  materia_prima_principal: '6400.0000',
  rendimento_pct: '50.00',
  desperdicio_pct: '50.00',
  custo_materia_prima: '61230.00',
  custo_unitario_medio: '19.1344',
  participacao_pct: {
    quantidade_lotes: '50.0',
    volume_produzido: '76.2',
    consumo_materia_prima: '76.2',
    materia_prima_principal: '76.2',
    custo_materia_prima: '35.0',
  },
}

const cortado = {
  data: itens(10),
  outros,
  total_itens: 25,
  medida: 'quantidade',
  unidade_da_medida: 'kg',
  destacados: 0,
  agrupar_por: 'produto',
  filtros: [],
}

const misturado = {
  ...cortado,
  medida: 'reais_de_materia_prima',
  unidade_da_medida: null,
  outros: {
    ...outros,
    unidade_medida: null,
    unidades_misturadas: true,
    volume_produzido: null,
    consumo_materia_prima: null,
    materia_prima_principal: null,
    rendimento_pct: null,
    desperdicio_pct: null,
    custo_unitario_medio: null,
    participacao_pct: { quantidade_lotes: '50.0', custo_materia_prima: '35.0' },
  },
}

let tela

const texto = (elemento) => elemento.text().replace(/\s+/g, ' ').trim()

function responderComparativo(resposta) {
  painelApi.comparativo.mockImplementation(async (params) => ({ ...resposta, ordenar_por: params.ordenar_por }))
}

function campo(inicioDoRotulo) {
  const rotulo = tela.findAll('label.campo__rotulo').find((r) => r.text().startsWith(inicioDoRotulo))
  return tela.get(`#${rotulo.attributes('for')}`)
}

async function abrirComparativo() {
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/', name: 'painel', component: PainelView }],
  })
  router.push('/')
  await router.isReady()
  tela = mount(PainelView, {
    attachTo: document.body,
    global: { plugins: [router], stubs: { RouterLink: true, teleport: true } },
  })
  await flushPromises()
  await tela.findAll('[role="tab"]').find((aba) => aba.text() === 'Comparativo').trigger('click')
  await flushPromises()
}

async function escolherIndicador(valor) {
  await campo('Indicador').setValue(valor)
  await flushPromises()
}

beforeEach(() => {
  setActivePinia(createPinia())
  painelApi.indicadores.mockResolvedValue(indicadores)
  painelApi.series.mockResolvedValue({ data: [] })
  responderComparativo(cortado)
})

afterEach(() => {
  tela?.unmount()
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('comparativo do painel com 10 lugares', () => {
  it('pede o comparativo com o indicador escolhido e pede de novo ao trocar o indicador', async () => {
    await abrirComparativo()

    expect(painelApi.comparativo).toHaveBeenLastCalledWith(
      expect.objectContaining({ agrupar_por: 'produto', ordenar_por: 'custo_unitario_medio' }),
    )

    await escolherIndicador('custo_materia_prima')

    expect(painelApi.comparativo).toHaveBeenLastCalledWith(
      expect.objectContaining({ agrupar_por: 'produto', ordenar_por: 'custo_materia_prima' }),
    )
  })

  it('mostra o aviso no alto, a linha dos outros com dinheiro e a regra embaixo do gráfico', async () => {
    await abrirComparativo()
    await escolherIndicador('custo_materia_prima')

    expect(texto(tela.get('.aviso-do-corte'))).toBe('Mostrando 10 de 25 produtos.')
    expect(texto(tela.get('.grafico__linha-final'))).toBe(
      'Outros 15 produtos: R$ 61.230,00 em matéria-prima, 35% do total.',
    )
    expect(texto(tela.get('.regra-do-comparativo'))).toBe(
      'Aparecem os 10 produtos que mais saíram para os clientes em todo o histórico, medidos em kg. As barras vão do maior para o menor em custo de matéria-prima, e os outros estão somados na linha de baixo.',
    )
  })

  it('a tabela do gráfico tem as 10 linhas e a linha dos outros', async () => {
    await abrirComparativo()
    await escolherIndicador('custo_materia_prima')

    expect(tela.findAll('.dados-do-grafico tbody tr')).toHaveLength(10)
    expect(texto(tela.get('.dados-do-grafico tfoot th'))).toBe('Outros 15 produtos')
    expect(texto(tela.get('.dados-do-grafico tfoot td'))).toBe('R$ 61.230,00')
  })

  it('a descrição em texto do gráfico diz quantos aparecem e cita a linha dos outros', async () => {
    await abrirComparativo()
    await escolherIndicador('custo_materia_prima')

    const descricao = tela.get('canvas.barras').attributes('aria-label').replace(/\s+/g, ' ')

    expect(descricao).toContain('Custo de matéria-prima, 10 valores. Mostrando 10 de 25 produtos.')
    expect(descricao).toContain('Outros 15 produtos: R$ 61.230,00 em matéria-prima, 35% do total.')
  })

  it('sem corte não mostra aviso, linha dos outros nem regra', async () => {
    responderComparativo({ ...cortado, data: itens(3), outros: null, total_itens: 3 })
    await abrirComparativo()

    expect(tela.text()).not.toContain('Mostrando')
    expect(tela.find('.grafico__linha-final').exists()).toBe(false)
    expect(tela.find('.regra-do-comparativo').exists()).toBe(false)
    expect(tela.find('.dados-do-grafico tfoot').exists()).toBe(false)
  })

  it('com unidades misturadas a linha dos outros mostra só o custo e a contagem', async () => {
    responderComparativo(misturado)
    await abrirComparativo()

    expect(texto(tela.get('.grafico__linha-final'))).toBe(
      'Outros 15 produtos: R$ 61.230,00 em matéria-prima, 35% do total, em 20 lotes. As quantidades não são somadas porque estão em unidades diferentes.',
    )
    expect(texto(tela.get('.dados-do-grafico tfoot td'))).toBe('unidades diferentes')
    expect(texto(tela.get('.regra-do-comparativo'))).toContain(
      'medidos em reais de matéria-prima, porque os produtos têm unidades diferentes',
    )
  })

  it('a resposta de um pedido antigo não substitui a do pedido novo', async () => {
    await abrirComparativo()

    let responderAntigo
    painelApi.comparativo.mockImplementationOnce(() => new Promise((resolver) => (responderAntigo = resolver)))
    await escolherIndicador('custo_materia_prima')
    await escolherIndicador('volume_produzido')

    responderAntigo({ ...cortado, data: itens(2, 'Antigo'), outros: null, total_itens: 2, ordenar_por: 'custo_materia_prima' })
    await flushPromises()

    expect(tela.findAll('.dados-do-grafico tbody tr')).toHaveLength(10)
    expect(tela.text()).not.toContain('Antigo 01')
  })
})

describe('textos do comparativo por lote e por matéria-prima', () => {
  it('a regra fala dos maiores no indicador, no masculino e no feminino', () => {
    const porLote = { data: itens(10, 'LT'), total_itens: 12, agrupar_por: 'lote', ordenar_por: 'rendimento_pct' }
    const porMateria = { data: itens(10, 'Fruta'), total_itens: 14, agrupar_por: 'materia_prima', ordenar_por: 'custo_materia_prima' }

    expect(regraDoComparativo(porLote, 'Rendimento')).toBe(
      'Aparecem os 10 lotes de maior rendimento. Os outros estão somados na linha de baixo.',
    )
    expect(regraDoComparativo(porMateria, 'Custo de matéria-prima')).toBe(
      'Aparecem as 10 matérias-primas de maior custo. As outras estão somadas na linha de baixo.',
    )
  })

  it('rendimento e custo por unidade dos outros dizem que saem da soma, menos quando é um só', () => {
    const formatador = (v) => v
    const dois = { agrupar_por: 'lote', outros: { ...outros, quantidade: 2, rotulo: 'Outros 2 lotes', rendimento_pct: '61.50' } }
    const um = { agrupar_por: 'lote', outros: { ...outros, quantidade: 1, rotulo: 'Outro lote', rendimento_pct: '61.50' } }

    expect(linhaDosOutros(dois, 'rendimento_pct', formatador).frase).toBe(
      'Outros 2 lotes: rendimento de 61,50%, calculado sobre a soma deles.',
    )
    expect(linhaDosOutros(um, 'rendimento_pct', formatador).frase).toBe('Outro lote: rendimento de 61,50%.')
    expect(linhaDosOutros(dois, 'volume_produzido', formatador).frase).toBe('Outros 2 lotes: 3.200 kg, 76,2% do total.')
  })

  it('por lote com unidades misturadas não repete a quantidade de lotes', () => {
    const resposta = {
      agrupar_por: 'lote',
      outros: { ...misturado.outros, quantidade: 40, rotulo: 'Outros 40 lotes', quantidade_lotes: 40 },
    }

    expect(linhaDosOutros(resposta, 'rendimento_pct', (v) => v).frase.replace(/\s+/g, ' ')).toBe(
      'Outros 40 lotes: R$ 61.230,00 em matéria-prima, 35% do total. As quantidades não são somadas porque estão em unidades diferentes.',
    )
  })
})

describe('produtos em destaque no painel', () => {
  async function escolherEmDestaque() {
    await campo('Produto').trigger('click')
    await flushPromises()
    await tela.findAll('[role="option"]').find((opcao) => opcao.text().includes('Em destaque')).trigger('click')
    await new Promise((resolver) => setTimeout(resolver, 400))
    await flushPromises()
  }

  it('a opção "Em destaque" manda em_destaque=1 sem produto_id, e a exportação segue o filtro', async () => {
    painelApi.indicadores.mockResolvedValue({ ...indicadores, destaques: { em_uso: 2, limite: 10 } })
    await abrirComparativo()
    await escolherEmDestaque()

    const pedido = painelApi.indicadores.mock.calls.at(-1)[0]
    expect(pedido).toMatchObject({ em_destaque: 1 })
    expect(pedido.produto_id).toBeUndefined()
    expect(painelApi.comparativo.mock.calls.at(-1)[0]).toMatchObject({ em_destaque: 1 })
    expect(texto(tela.get('h1 + p'))).toBe('Todo o histórico, só os produtos em destaque.')

    painelApi.arquivo.mockRejectedValue(new Error('sem rede'))
    tela.findComponent({ name: 'MenuExportar' }).vm.$emit('escolher', {
      chave: 'resumo',
      caminho: '/relatorios/periodo/pdf',
      nomePadrao: 'resumo.pdf',
    })
    await flushPromises()

    expect(painelApi.arquivo).toHaveBeenCalledWith('/relatorios/periodo/pdf', expect.objectContaining({ em_destaque: 1 }), 'resumo.pdf')
  })

  it('sem nenhum produto marcado, diz como marcar no lugar de um painel vazio', async () => {
    painelApi.indicadores.mockResolvedValue({ ...indicadores, destaques: { em_uso: 0, limite: 10 } })
    await abrirComparativo()
    await escolherEmDestaque()

    const aviso = tela.findAll('.alerta--info').find((elemento) => elemento.text().includes('Nenhum produto em destaque'))
    expect(texto(aviso)).toBe('Nenhum produto em destaque. Marque Destacar no painel no cadastro do produto.')
    expect(aviso.attributes('role')).toBe('status')
    expect(tela.find('.regua').exists()).toBe(false)
    expect(tela.find('canvas.barras').exists()).toBe(false)
  })

  it('marca os destacados com texto no gráfico, na tabela e na descrição, e explica a regra', async () => {
    responderComparativo({
      ...cortado,
      destacados: 3,
      data: itens(10).map((item, i) => ({
        ...item,
        destaque: i < 3,
        sem_lote_no_periodo: i === 2,
        ...(i === 2 ? { quantidade_lotes: 0, custo_materia_prima: null, custo_unitario_medio: null } : {}),
      })),
    })
    await abrirComparativo()

    const rotulos = tela.findComponent({ name: 'Bar' }).props('data').labels
    expect(rotulos[0]).toEqual(['Polpa 01', '(em destaque)'])
    expect(rotulos[2]).toEqual(['Polpa 03', '(em destaque, sem lote no período)'])
    expect(rotulos[3]).toBe('Polpa 04')
    expect(texto(tela.findAll('.dados-do-grafico tbody th')[0])).toBe('Polpa 01 (em destaque)')
    expect(texto(tela.findAll('.dados-do-grafico tbody td')[2])).toBe('—')

    const descricao = tela.get('canvas.barras').attributes('aria-label')
    expect(descricao).toContain('Em destaque: Polpa 01, Polpa 02 e Polpa 03.')
    expect(descricao).toContain('Sem lote no período: Polpa 03.')

    expect(texto(tela.get('.regra-do-comparativo'))).toBe(
      'Os 10 lugares vão primeiro para os 3 produtos em destaque e depois para os 7 que mais saíram para os clientes em todo o histórico, medidos em kg. As barras vão do maior para o menor em custo por unidade, e os outros estão somados na linha de baixo.',
    )
  })

  it('a regra concorda no singular e quando os 10 lugares são dos destacados', () => {
    const base = { ...cortado, ordenar_por: 'volume_produzido' }

    expect(regraDoComparativo({ ...base, destacados: 1 }, 'Volume produzido')).toContain(
      'Os 10 lugares vão primeiro para o produto em destaque e depois para os 9 que mais saíram',
    )
    expect(regraDoComparativo({ ...base, destacados: 9 }, 'Volume produzido')).toContain(
      'para os 9 produtos em destaque e depois para o que mais saiu para os clientes em todo o histórico, medido em kg.',
    )
    expect(regraDoComparativo({ ...base, destacados: 10 }, 'Volume produzido')).toBe(
      'Aparecem os 10 produtos em destaque, marcados no cadastro. As barras vão do maior para o menor em volume produzido, e os outros estão somados na linha de baixo.',
    )
  })
})
