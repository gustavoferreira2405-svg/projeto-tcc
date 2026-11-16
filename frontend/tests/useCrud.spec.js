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

  it('o aviso de exclusão usa a descrição do registro, como o código do recebimento', async () => {
    const servidor = { ...api({}), excluir: vi.fn().mockResolvedValue(undefined) }
    const crud = useCrud({
      api: servidor,
      formVazio: () => ({}),
      rotuloItem: 'recebimento',
      descreverItem: (recebimento) => recebimento.codigo,
    })

    crud.pedirExclusao({ id: 90, codigo: 'ENT-20261016-001' })
    await crud.confirmarExclusao()

    expect(servidor.excluir).toHaveBeenCalledWith(90)
    expect(textosDosAvisos()).toEqual(['Excluído: ENT-20261016-001.'])
  })

  it('sem descrição própria, o aviso de exclusão usa o nome do cadastro', async () => {
    const servidor = { ...api({}), excluir: vi.fn().mockResolvedValue(undefined) }
    const crud = useCrud({ api: servidor, formVazio: () => ({}), rotuloItem: 'fornecedor' })

    crud.pedirExclusao({ id: 10, nome: 'Sitio Boa Esperanca' })
    await crud.confirmarExclusao()

    expect(textosDosAvisos()).toEqual(['Excluído: Sitio Boa Esperanca.'])
  })

  it('a edição avisa com a mesma descrição da exclusão', async () => {
    const crud = useCrud({
      api: api({ id: 90, codigo: 'ENT-20261016-001' }),
      formVazio: () => ({}),
      rotuloItem: 'recebimento',
      descreverItem: (recebimento) => recebimento.codigo,
    })

    crud.abrirEdicao({ id: 90, codigo: 'ENT-20261016-001' })
    await crud.salvar()

    expect(textosDosAvisos()).toEqual(['Alterações salvas: ENT-20261016-001.'])
  })

  it('registro sem descrição nunca vira um aviso com dois-pontos vazio', async () => {
    const servidor = { ...api({}), excluir: vi.fn().mockResolvedValue(undefined) }
    const crud = useCrud({ api: servidor, formVazio: () => ({}), rotuloItem: 'registro' })

    crud.pedirExclusao({ id: 1 })
    await crud.confirmarExclusao()

    expect(textosDosAvisos()).toEqual(['Excluído.'])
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
