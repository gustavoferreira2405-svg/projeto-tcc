import { mount } from '@vue/test-utils'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick, ref } from 'vue'

import CampoBusca from '@/components/ui/CampoBusca.vue'

const produtos = [
  { valor: 1, rotulo: 'Polpa de Acerola', detalhe: 'kg' },
  { valor: 2, rotulo: 'Polpa de Maçã', detalhe: 'kg' },
  { valor: 3, rotulo: 'Polpa de Manga', detalhe: 'kg' },
  { valor: 4, rotulo: 'Doce de Goiaba', detalhe: 'un', inativo: true },
]

function montar(props = {}) {
  const valor = ref(props.modelValue ?? '')
  const campo = mount(CampoBusca, {
    attachTo: document.body,
    props: {
      rotulo: 'Produto',
      opcoes: produtos,
      ...props,
      modelValue: valor.value,
      'onUpdate:modelValue': (novo) => {
        valor.value = novo
        campo.setProps({ modelValue: novo })
      },
    },
  })
  return { campo, valor, entrada: campo.get('input') }
}

const opcoes = (campo) => campo.findAll('[role="option"]').map((o) => o.get('.campo-busca__nome').text())

let montados = []
beforeEach(() => {
  montados = []
})
afterEach(() => {
  montados.forEach((m) => m.unmount())
  document.body.innerHTML = ''
})

function guardar(resultado) {
  montados.push(resultado.campo)
  return resultado
}

describe('CampoBusca', () => {
  it('segue o padrão combobox do WAI-ARIA', async () => {
    const { entrada, campo } = guardar(montar())
    expect(entrada.attributes('role')).toBe('combobox')
    expect(entrada.attributes('aria-expanded')).toBe('false')
    expect(entrada.attributes('aria-autocomplete')).toBe('list')
    const lista = campo.get('[role="listbox"]')
    expect(entrada.attributes('aria-controls')).toBe(lista.attributes('id'))
    expect(campo.get('label').attributes('for')).toBe(entrada.attributes('id'))
  })

  it('filtra sem diferenciar maiúsculas nem acentos e destaca o trecho', async () => {
    const { entrada, campo } = guardar(montar())
    await entrada.setValue('MACA')
    expect(entrada.attributes('aria-expanded')).toBe('true')
    expect(opcoes(campo)).toEqual(['Polpa de Maçã'])
    expect(campo.get('[role="option"] mark').text()).toBe('Maçã')
  })

  it('a seta abre a lista completa e o Esc fecha', async () => {
    const { campo, entrada } = guardar(montar())
    await campo.get('button[aria-label="Abrir a lista de Produto"]').trigger('click')
    expect(entrada.attributes('aria-expanded')).toBe('true')
    expect(opcoes(campo)).toHaveLength(4)
    expect(campo.text()).toContain('inativo')
    await entrada.trigger('keydown', { key: 'Escape' })
    expect(entrada.attributes('aria-expanded')).toBe('false')
  })

  it('navega pelo teclado e a escolha atualiza o v-model com o id', async () => {
    const { campo, entrada, valor } = guardar(montar())
    await entrada.setValue('polpa')
    await entrada.trigger('keydown', { key: 'ArrowDown' })
    await entrada.trigger('keydown', { key: 'ArrowDown' })
    const ativa = campo.findAll('[role="option"]')[1]
    expect(entrada.attributes('aria-activedescendant')).toBe(ativa.attributes('id'))
    await entrada.trigger('keydown', { key: 'ArrowUp' })
    await entrada.trigger('keydown', { key: 'ArrowUp' })
    expect(entrada.attributes('aria-activedescendant')).toBe(campo.findAll('[role="option"]')[2].attributes('id'))
    await entrada.trigger('keydown', { key: 'Enter' })
    expect(valor.value).toBe(3)
    expect(entrada.element.value).toBe('Polpa de Manga')
    expect(entrada.attributes('aria-expanded')).toBe('false')
    expect(campo.emitted('escolher').at(-1)[0].valor).toBe(3)
  })

  it('clicar numa opção escolhe e marca aria-selected', async () => {
    const { campo, entrada, valor } = guardar(montar())
    await entrada.trigger('click')
    await campo.findAll('[role="option"]')[0].trigger('click')
    expect(valor.value).toBe(1)
    await entrada.trigger('click')
    expect(campo.findAll('[role="option"]')[0].attributes('aria-selected')).toBe('true')
    expect(campo.findAll('[role="option"]')[1].attributes('aria-selected')).toBe('false')
  })

  it('mostra o nome do valor que já vem preenchido', () => {
    const { entrada } = guardar(montar({ modelValue: 2 }))
    expect(entrada.element.value).toBe('Polpa de Maçã')
  })

  it('texto que não é opção volta ao valor anterior e avisa junto ao campo', async () => {
    const { campo, entrada, valor } = guardar(montar({ modelValue: 1 }))
    await entrada.setValue('banana')
    await entrada.trigger('focusout')
    expect(valor.value).toBe(1)
    expect(entrada.element.value).toBe('Polpa de Acerola')
    const aviso = campo.get('.campo-busca__aviso')
    expect(aviso.text()).toBe('“banana” não está na lista. O campo voltou para “Polpa de Acerola”.')
    expect(entrada.attributes('aria-describedby')).toContain(aviso.attributes('id'))
  })

  it('texto igual a uma opção é aceito ao sair do campo', async () => {
    const { entrada, valor } = guardar(montar())
    await entrada.setValue('polpa de manga')
    await entrada.trigger('focusout')
    expect(valor.value).toBe(3)
  })

  it('Tab sai do campo sem perder o que foi escolhido', async () => {
    const { entrada, valor } = guardar(montar({ modelValue: 2 }))
    await entrada.trigger('click')
    await entrada.trigger('keydown', { key: 'ArrowDown' })
    await entrada.trigger('keydown', { key: 'Tab' })
    await entrada.trigger('focusout')
    expect(valor.value).toBe(2)
    expect(entrada.element.value).toBe('Polpa de Maçã')
  })

  it('o botão × limpa o campo', async () => {
    const { campo, entrada, valor } = guardar(montar({ modelValue: 3 }))
    await campo.get('button[aria-label="Limpar Produto"]').trigger('click')
    expect(valor.value).toBe('')
    expect(entrada.element.value).toBe('')
  })

  it('avisa quando nada combina', async () => {
    const { campo, entrada } = guardar(montar())
    await entrada.setValue('xyz')
    expect(opcoes(campo)).toEqual([])
    expect(campo.text()).toContain('Nenhum resultado para “xyz”.')
  })

  it('no filtro, oferece "Todos" e volta para ele com texto inválido', async () => {
    const { campo, entrada, valor } = guardar(montar({ opcaoTodos: 'Todos', modelValue: 3 }))
    await entrada.trigger('click')
    expect(opcoes(campo)[0]).toBe('Todos')
    await campo.findAll('[role="option"]')[0].trigger('click')
    expect(valor.value).toBe('')
    expect(entrada.attributes('placeholder')).toBe('Todos')
    await entrada.setValue('nada disso')
    await entrada.trigger('focusout')
    expect(campo.get('.campo-busca__aviso').text()).toContain('O filtro voltou para “Todos”.')
  })

  it('avisa quando a lista mostra só parte das opções', async () => {
    const muitas = Array.from({ length: 120 }, (_, i) => ({ valor: i + 1, rotulo: `Cliente ${i + 1}` }))
    const { campo } = guardar(montar({ opcoes: muitas, limite: 50 }))
    await campo.get('button[aria-label="Abrir a lista de Produto"]').trigger('click')
    expect(opcoes(campo)).toHaveLength(50)
    expect(campo.text()).toContain('Mostrando 50 de 120. Continue digitando para refinar.')
  })

  it('o Esc com a lista aberta não fecha a janela em volta', async () => {
    const { entrada } = guardar(montar())
    const fora = vi.fn()
    document.body.addEventListener('keydown', fora)
    await entrada.setValue('polpa')
    await entrada.trigger('keydown', { key: 'Escape' })
    expect(fora).not.toHaveBeenCalled()
    document.body.removeEventListener('keydown', fora)
  })
})

describe('CampoBusca com busca no servidor', () => {
  beforeEach(() => vi.useFakeTimers())
  afterEach(() => vi.useRealTimers())

  function servidor() {
    const pedidos = []
    const buscar = vi.fn((termo, { id } = {}) => {
      let resolver
      const promessa = new Promise((r) => (resolver = r))
      pedidos.push({ termo, id, responder: (lista, total) => resolver({ opcoes: lista, total: total ?? lista.length }) })
      return promessa
    })
    return { buscar, pedidos }
  }

  it('espera a digitação parar, mostra o carregamento e descarta respostas antigas', async () => {
    const { buscar, pedidos } = servidor()
    const { campo, entrada } = guardar(montar({ opcoes: null, buscar, espera: 300 }))

    await entrada.setValue('ac')
    expect(buscar).not.toHaveBeenCalled()
    expect(campo.text()).toContain('Buscando…')

    await vi.advanceTimersByTimeAsync(300)
    expect(buscar).toHaveBeenCalledTimes(1)

    await entrada.setValue('acer')
    await vi.advanceTimersByTimeAsync(300)
    expect(buscar).toHaveBeenCalledTimes(2)

    pedidos[1].responder([{ valor: 1, rotulo: 'Polpa de Acerola' }])
    await nextTick()
    pedidos[0].responder([{ valor: 9, rotulo: 'Resposta antiga' }])
    await vi.advanceTimersByTimeAsync(0)
    await nextTick()

    expect(opcoes(campo)).toEqual(['Polpa de Acerola'])
    expect(pedidos.map((p) => p.termo)).toEqual(['ac', 'acer'])
  })

  it('busca o nome do valor preenchido pelo id', async () => {
    const { buscar, pedidos } = servidor()
    const { entrada } = guardar(montar({ opcoes: null, buscar, modelValue: 7 }))
    expect(pedidos[0].id).toBe(7)
    pedidos[0].responder([{ valor: 7, rotulo: 'Polpa de Caju' }])
    await vi.advanceTimersByTimeAsync(0)
    await nextTick()
    expect(entrada.element.value).toBe('Polpa de Caju')
  })

  it('a seta busca a lista completa sem esperar', async () => {
    const { buscar, pedidos } = servidor()
    const { campo } = guardar(montar({ opcoes: null, buscar }))
    await campo.get('button[aria-label="Abrir a lista de Produto"]').trigger('click')
    expect(buscar).toHaveBeenCalledTimes(1)
    expect(pedidos[0].termo).toBe('')
    pedidos[0].responder([{ valor: 1, rotulo: 'Polpa de Acerola' }], 230)
    await vi.advanceTimersByTimeAsync(0)
    await nextTick()
    expect(campo.text()).toContain('Mostrando 1 de 230. Continue digitando para refinar.')
  })

  it('mostra a nota da busca, como os itens vencidos que ficaram de fora', async () => {
    const pedidos = []
    const buscar = vi.fn((termo) => new Promise((resolver) => pedidos.push({ termo, resolver })))
    const { campo, entrada } = guardar(montar({ opcoes: null, buscar }))

    await campo.get('button[aria-label="Abrir a lista de Produto"]').trigger('click')
    pedidos[0].resolver({ opcoes: [], total: 0, nota: '2 recebimentos vencidos em 21/10/2026 não aparecem.' })
    await vi.advanceTimersByTimeAsync(0)
    await nextTick()
    expect(campo.text()).toContain('Nenhuma opção disponível.')
    expect(campo.text()).toContain('2 recebimentos vencidos em 21/10/2026 não aparecem.')

    await entrada.setValue('ac')
    expect(campo.text()).not.toContain('não aparecem')
    await vi.advanceTimersByTimeAsync(300)
    pedidos[1].resolver({ opcoes: [{ valor: 1, rotulo: 'Polpa de Acerola' }], total: 1 })
    await vi.advanceTimersByTimeAsync(0)
    await nextTick()
    expect(opcoes(campo)).toEqual(['Polpa de Acerola'])
    expect(campo.text()).not.toContain('não aparecem')
  })
})

describe('CampoBusca com opções fixas', () => {
  const emDestaque = { valor: 'em_destaque', rotulo: 'Em destaque', detalhe: 'Os marcados no cadastro do produto' }

  it('a opção fixa vem logo depois de "Todos", funciona pelo teclado e é anunciada como as outras', async () => {
    const { campo, entrada, valor } = guardar(montar({ opcaoTodos: 'Todos', opcoesFixas: [emDestaque] }))

    await entrada.trigger('click')
    expect(opcoes(campo).slice(0, 3)).toEqual(['Todos', 'Em destaque', 'Polpa de Acerola'])
    const fixa = campo.findAll('[role="option"]')[1]
    expect(fixa.element.closest('[role="listbox"]')).not.toBeNull()
    expect(fixa.attributes('aria-selected')).toBe('false')

    await entrada.trigger('keydown', { key: 'ArrowDown' })
    expect(entrada.attributes('aria-activedescendant')).toBe(fixa.attributes('id'))
    await entrada.trigger('keydown', { key: 'Enter' })

    expect(valor.value).toBe('em_destaque')
    expect(entrada.element.value).toBe('Em destaque')
    expect(campo.emitted('escolher').at(-1)[0]).toMatchObject({ valor: 'em_destaque', rotulo: 'Em destaque', fixa: true })

    await entrada.trigger('click')
    expect(campo.findAll('[role="option"]')[1].attributes('aria-selected')).toBe('true')
    expect(entrada.attributes('aria-activedescendant')).toBe(campo.findAll('[role="option"]')[1].attributes('id'))
  })

  it('a busca também encontra a opção fixa, e o texto dela é aceito ao sair do campo', async () => {
    const { campo, entrada, valor } = guardar(montar({ opcaoTodos: 'Todos', opcoesFixas: [emDestaque] }))

    await entrada.setValue('destaq')
    expect(opcoes(campo)).toEqual(['Em destaque'])

    await entrada.setValue('em destaque')
    await entrada.trigger('focusout')
    expect(valor.value).toBe('em_destaque')
  })
})

describe('CampoBusca com opções fixas e busca no servidor', () => {
  it('o valor fixo já preenchido mostra o rótulo sem perguntar ao servidor', async () => {
    const buscar = vi.fn(async () => ({ opcoes: [], total: 0 }))
    const { entrada } = guardar(
      montar({ opcoes: null, buscar, opcaoTodos: 'Todos', opcoesFixas: [{ valor: 'em_destaque', rotulo: 'Em destaque' }], modelValue: 'em_destaque' }),
    )
    await nextTick()

    expect(entrada.element.value).toBe('Em destaque')
    expect(buscar).not.toHaveBeenCalled()
  })
})
