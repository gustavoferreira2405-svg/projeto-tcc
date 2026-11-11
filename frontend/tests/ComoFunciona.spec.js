import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

import CabecalhoPagina from '@/components/ui/CabecalhoPagina.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'

const vazia = { template: '<div />' }

async function roteador() {
  const instancia = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: vazia },
      { path: '/ajuda/:topico?', name: 'ajuda', component: vazia },
    ],
  })
  await instancia.push('/')
  return instancia
}

const link = (caixa) => caixa.find('.como-funciona__ajuda')
const corpo = (caixa) => caixa.get('.como-funciona__texto')

describe('ComoFunciona', () => {
  it('no fim da caixa aberta, leva ao tópico da central de ajuda', async () => {
    const caixa = mount(ComoFunciona, {
      props: { topico: 'registrar-lote' },
      slots: { default: '<p>O lote liga a matéria-prima ao produto.</p>' },
      global: { plugins: [await roteador()] },
    })

    expect(corpo(caixa).attributes('style')).toContain('display: none')

    await caixa.get('button').trigger('click')

    expect(corpo(caixa).attributes('style') ?? '').not.toContain('display: none')
    expect(corpo(caixa).text()).toContain('O lote liga a matéria-prima ao produto.')
    expect(link(caixa).text()).toBe('Ver o passo a passo na central de ajuda')
    expect(link(caixa).attributes('href')).toBe('/ajuda/registrar-lote')
    expect(corpo(caixa).element.lastElementChild).toBe(link(caixa).element)
  })

  it('sem tópico, a caixa não mostra o link', async () => {
    const caixa = mount(ComoFunciona, {
      slots: { default: '<p>Texto.</p>' },
      global: { plugins: [await roteador()] },
    })

    expect(link(caixa).exists()).toBe(false)
  })
})

describe('CabecalhoPagina', () => {
  it('repassa o tópico para a caixa "Como funciona"', async () => {
    const cabecalho = mount(CabecalhoPagina, {
      props: { titulo: 'Recebimentos de matéria-prima', topico: 'registrar-recebimento' },
      slots: { ajuda: '<p>O recebimento é o primeiro dos três registros.</p>' },
      global: { plugins: [await roteador()] },
    })

    expect(link(cabecalho).attributes('href')).toBe('/ajuda/registrar-recebimento')
  })

  it('sem o texto da caixa, não mostra caixa nem link', async () => {
    const cabecalho = mount(CabecalhoPagina, {
      props: { titulo: 'Produtos', topico: 'cadastrar' },
      global: { plugins: [await roteador()] },
    })

    expect(cabecalho.find('.como-funciona').exists()).toBe(false)
    expect(link(cabecalho).exists()).toBe(false)
  })
})
