import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'

import { useCrud } from '@/composables/useCrud'
import { useAvisosStore } from '@/stores/avisos'

function api(salvo) {
  return {
    listar: vi.fn().mockResolvedValue({ data: [], meta: { current_page: 1, last_page: 1, total: 0 } }),
    criar: vi.fn().mockResolvedValue(salvo),
    atualizar: vi.fn().mockResolvedValue(salvo),
  }
}

const textosDosAvisos = () => useAvisosStore().avisos.map((aviso) => aviso.texto)

beforeEach(() => {
  setActivePinia(createPinia())
})

describe('useCrud', () => {
  it('sem aoCriar, fecha o formulário e avisa como antes', async () => {
    const crud = useCrud({
      api: api({ id: 1, nome: 'Polpa de Acerola' }),
      formVazio: () => ({ nome: '' }),
      rotuloItem: 'produto',
    })

    crud.abrirCriacao()
    expect(await crud.salvar()).toBe(true)

    expect(crud.modalAberto).toBe(false)
    expect(textosDosAvisos()).toEqual(['Cadastro concluído: Polpa de Acerola.'])
  })

  it('com aoCriar, entrega o registro criado no lugar do aviso', async () => {
    const aoCriar = vi.fn()
    const salvo = { id: 7, codigo: 'ENT-20260912-003', acoes: { etiqueta: true } }
    const crud = useCrud({ api: api(salvo), formVazio: () => ({}), rotuloItem: 'recebimento', aoCriar })

    crud.abrirCriacao()
    await crud.salvar()

    expect(crud.modalAberto).toBe(false)
    expect(aoCriar).toHaveBeenCalledWith(salvo)
    expect(textosDosAvisos()).toEqual([])
  })

  it('o título da janela segue o gênero do cadastro', () => {
    const produto = useCrud({ api: api({}), formVazio: () => ({}), rotuloItem: 'produto' })
    const materiaPrima = useCrud({
      api: api({}),
      formVazio: () => ({}),
      rotuloItem: 'matéria-prima',
      tituloNovo: 'Nova matéria-prima',
    })

    produto.abrirCriacao()
    materiaPrima.abrirCriacao()
    expect(produto.tituloForm).toBe('Novo produto')
    expect(materiaPrima.tituloForm).toBe('Nova matéria-prima')

    materiaPrima.abrirEdicao({ id: 3, nome: 'Manga' })
    expect(materiaPrima.tituloForm).toBe('Editar matéria-prima')
  })

  it('na edição, aoCriar não é chamado e o aviso continua', async () => {
    const aoCriar = vi.fn()
    const crud = useCrud({ api: api({ id: 7, nome: 'Manga' }), formVazio: () => ({}), rotuloItem: 'recebimento', aoCriar })

    crud.abrirEdicao({ id: 7, nome: 'Manga' })
    await crud.salvar()

    expect(aoCriar).not.toHaveBeenCalled()
    expect(textosDosAvisos()).toEqual(['Alterações salvas: Manga.'])
  })
})
