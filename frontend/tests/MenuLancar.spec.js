import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

import MenuLancar from '@/components/navegacao/MenuLancar.vue'

const vazia = { template: '<div />' }
let menu

async function montar(variante) {
  const roteador = createRouter({
    history: createMemoryHistory(),
    routes: [
      { path: '/', component: vazia },
      { path: '/recebimentos', name: 'recebimentos', component: vazia },
      { path: '/lotes/novo', name: 'lotes.novo', component: vazia },
      { path: '/expedicoes/nova', name: 'expedicoes.nova', component: vazia },
    ],
  })
  await roteador.push('/')
  menu = mount(MenuLancar, { props: { variante }, attachTo: document.body, global: { plugins: [roteador] } })
}

function botaoEm({ bottom, left }) {
  menu.element.getBoundingClientRect = () => ({ top: bottom - 44, bottom, left, right: left + 228, width: 228, height: 44 })
}

async function abrir() {
  await menu.find('.lancar__botao').trigger('click')
  await flushPromises()
}

const painel = () => menu.find('.lancar__painel')
const posicao = (nome) => painel().element.style.getPropertyValue(nome)

afterEach(() => {
  menu?.unmount()
  menu = undefined
})

describe('MenuLancar', () => {
  it('no menu lateral, abre o painel fixo logo abaixo do botão, com o foco na primeira opção', async () => {
    await montar('menu')
    botaoEm({ bottom: 120, left: 12 })
    await abrir()

    expect(painel().isVisible()).toBe(true)
    expect(posicao('--lancar-topo')).toBe('120px')
    expect(posicao('--lancar-esquerda')).toBe('12px')
    expect(document.activeElement.textContent).toContain('Recebimento')
  })

  it('acompanha o botão quando o menu rola e para de acompanhar depois de fechar com Esc', async () => {
    await montar('menu')
    botaoEm({ bottom: 120, left: 12 })
    await abrir()

    const menuLateral = document.createElement('div')
    document.body.append(menuLateral)
    botaoEm({ bottom: 90, left: 12 })
    menuLateral.dispatchEvent(new Event('scroll'))
    await flushPromises()
    expect(posicao('--lancar-topo')).toBe('90px')

    await menu.trigger('keydown', { key: 'Escape' })
    expect(painel().isVisible()).toBe(false)
    expect(document.activeElement).toBe(menu.find('.lancar__botao').element)

    botaoEm({ bottom: 40, left: 12 })
    menuLateral.dispatchEvent(new Event('scroll'))
    await flushPromises()
    expect(posicao('--lancar-topo')).toBe('90px')
    menuLateral.remove()
  })

  it('no celular, a folha de baixo abre sem posição calculada', async () => {
    await montar('barra')
    botaoEm({ bottom: 837, left: 156 })
    await abrir()

    expect(painel().isVisible()).toBe(true)
    expect(posicao('--lancar-topo')).toBe('')
    expect(posicao('--lancar-esquerda')).toBe('')
  })
})
