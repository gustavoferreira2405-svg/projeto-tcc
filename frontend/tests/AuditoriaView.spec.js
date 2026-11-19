import { flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/administracao', () => ({ auditoriaApi: { listar: vi.fn() } }))

import { auditoriaApi } from '@/api/administracao'
import AuditoriaView from '@/views/admin/AuditoriaView.vue'

const vazia = { template: '<div />' }

function registro(dados) {
  return {
    id: 1,
    entidade: 'Lote',
    entidade_id: 130,
    usuario: { id: 9, nome: 'Carlos Menezes', email: 'gerente@polpadovale.com.br' },
    ip: '127.0.0.1',
    registrado_em: '2026-11-05T17:32:00+00:00',
    alteracoes: [],
    linhas: null,
    ...dados,
  }
}

async function abrir(registros) {
  auditoriaApi.listar.mockResolvedValue({
    data: registros,
    opcoes: { acoes: [], entidades: [] },
    meta: { last_page: 1, total: registros.length },
  })
  const roteador = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: vazia },
      { path: '/ajuda/:topico?', name: 'ajuda', component: vazia },
    ],
  })
  await roteador.push('/')
  const tela = mount(AuditoriaView, { global: { plugins: [roteador] } })
  await flushPromises()
  return tela
}

describe('AuditoriaView', () => {
  beforeEach(() => auditoriaApi.listar.mockReset())

  it('mostra a correção das linhas do lote com palavras, sem JSON', async () => {
    const tela = await abrir([
      registro({
        acao: 'atualizou',
        linhas: {
          titulo: 'Matérias-primas consumidas',
          itens: [
            {
              situacao: 'alterou',
              descricao: 'Manga Tommy in natura, recebimento ENT-20261105-001, principal',
              detalhe: null,
              mudancas: [{ rotulo: 'Quantidade', de: '50 kg', para: '60 kg' }],
            },
            {
              situacao: 'retirou',
              descricao: 'Acido citrico, recebimento ENT-20260901-006',
              detalhe: '0,05 kg',
              mudancas: [],
            },
          ],
        },
      }),
    ])

    const linhas = tela.get('.linhas')
    expect(linhas.attributes('aria-label')).toBe('Matérias-primas consumidas')
    expect(linhas.text()).toContain('Matérias-primas consumidas')
    expect(linhas.text()).toContain('Alterou Manga Tommy in natura, recebimento ENT-20261105-001, principal')
    expect(linhas.text().replace(/\s+/g, ' ')).toContain('Quantidade: de 50 kg para 60 kg')
    expect(linhas.text()).toContain('Retirou Acido citrico, recebimento ENT-20260901-006: 0,05 kg')
    expect(tela.text()).not.toContain('{')
  })

  it('mostra a exclusão como o registro estava, com os lotes expedidos', async () => {
    const tela = await abrir([
      registro({
        acao: 'excluiu',
        entidade: 'Expedicao',
        entidade_id: 68,
        alteracoes: [{ campo: 'documento_fiscal', de: 'NF-e 1234', para: null }],
        linhas: {
          titulo: 'Lotes expedidos',
          itens: [{ situacao: null, descricao: 'PMA-20261105-001, Polpa de Manga', detalhe: '20 kg', mudancas: [] }],
        },
      }),
    ])

    expect(tela.text()).toContain('Como estava ao ser excluída')
    expect(tela.get('.valores').text()).toContain('NF-e 1234')
    expect(tela.find('table.alteracoes').exists()).toBe(false)
    expect(tela.get('.linhas').text()).toContain('PMA-20261105-001, Polpa de Manga: 20 kg')
  })

  it('mostra o título do registro e os campos com os rótulos da API', async () => {
    const tela = await abrir([
      registro({
        acao: 'atualizou',
        titulo: 'PMA-20261105-001',
        alteracoes: [{ campo: 'quantidade_produzida', rotulo: 'Quantidade produzida', de: '30 kg', para: '31 kg' }],
      }),
      registro({
        id: 2,
        acao: 'criou',
        entidade: 'Expedicao',
        entidade_id: 68,
        titulo: '#68, Mercado Bom Preço',
        alteracoes: [{ campo: 'cliente_id', rotulo: 'Cliente', de: null, para: 'Mercado Bom Preço' }],
      }),
    ])

    const titulos = tela.findAll('.evento__entidade').map((titulo) => titulo.text())
    expect(titulos).toEqual(['Lote de produção PMA-20261105-001', 'Expedição #68, Mercado Bom Preço'])
    expect(tela.get('table.alteracoes').text()).toContain('Quantidade produzida')
    expect(tela.get('table.alteracoes').text()).not.toContain('quantidade_produzida')
    expect(tela.get('.valores').text()).toContain('Cliente')
    expect(tela.get('.valores').text()).not.toContain('cliente_id')
  })

  it('registro antigo, sem linhas, aparece sem a seção das linhas', async () => {
    const tela = await abrir([
      registro({
        acao: 'atualizou',
        alteracoes: [{ campo: 'quantidade_produzida', de: '30.0000', para: '31.0000' }],
      }),
    ])

    expect(tela.find('.linhas').exists()).toBe(false)
    expect(tela.get('table.alteracoes').text()).toContain('31.0000')
  })

  it('mostra os valores fora do costume que a pessoa confirmou', async () => {
    const tela = await abrir([
      registro({
        acao: 'criou',
        entidade: 'Recebimento',
        conferencia: {
          titulo: 'Valores fora do costume, confirmados',
          itens: [
            { rotulo: 'Quantidade recebida', texto: '50.000 kg; o de costume é perto de 600 kg' },
            { rotulo: 'Preço pago por unidade', texto: 'fora do costume' },
          ],
        },
      }),
    ])

    const bloco = tela.get('.conferencia')
    expect(bloco.attributes('aria-label')).toBe('Valores fora do costume, confirmados')
    expect(bloco.findAll('li').map((item) => item.text().replace(/\s+/g, ' '))).toEqual([
      'Quantidade recebida: 50.000 kg; o de costume é perto de 600 kg',
      'Preço pago por unidade: fora do costume',
    ])
  })
})
