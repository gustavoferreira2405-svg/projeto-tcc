import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { nextTick } from 'vue'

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

const conferirValores = (avisos) =>
  Object.assign(new Error('422'), {
    response: { status: 422, data: { message: 'Confira os valores antes de salvar.', motivo: 'conferir_valores', avisos } },
  })

const quantidadeAlta = {
  codigo: 'quantidade_alta',
  campo: 'quantidade_recebida',
  mensagem: 'A quantidade, 50.000 kg, é cerca de 83 vezes o que costuma chegar de Goiaba in natura, perto de 600 kg.',
}

function crudDoRecebimento(servidor) {
  const crud = useCrud({
    api: servidor,
    formVazio: () => ({ quantidade_recebida: '', observacoes: '' }),
    rotuloItem: 'recebimento',
  })
  crud.abrirCriacao()
  crud.form.quantidade_recebida = '50000'
  return crud
}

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

  it('a conferência do servidor abre o quadro sem erro de campo, e o reenvio manda os códigos vistos', async () => {
    const servidor = api({ id: 5, codigo: 'ENT-20261119-001' })
    servidor.criar.mockRejectedValueOnce(conferirValores([quantidadeAlta]))
    const crud = crudDoRecebimento(servidor)

    expect(await crud.salvar()).toBe(false)

    expect(crud.conferencia.pendente).toBe(true)
    expect(crud.conferencia.avisos).toEqual([quantidadeAlta])
    expect(crud.erros).toEqual({})
    expect(crud.erroForm).toBe('')
    expect(crud.modalAberto).toBe(true)
    expect(servidor.criar).toHaveBeenLastCalledWith({ quantidade_recebida: '50000', observacoes: '' })

    expect(await crud.salvar()).toBe(true)

    expect(servidor.criar).toHaveBeenLastCalledWith({
      quantidade_recebida: '50000',
      observacoes: '',
      avisos_confirmados: ['quantidade_alta'],
    })
    expect(crud.conferencia.pendente).toBe(false)
  })

  it('mudar o campo avisado desfaz a confirmação, e mudar outro campo não', async () => {
    const servidor = api({ id: 5, codigo: 'ENT-20261119-001' })
    servidor.criar.mockRejectedValueOnce(conferirValores([quantidadeAlta]))
    const crud = crudDoRecebimento(servidor)
    await crud.salvar()

    crud.form.observacoes = 'Nota conferida'
    await nextTick()
    expect(crud.conferencia.pendente).toBe(true)

    crud.form.quantidade_recebida = '500'
    await nextTick()
    expect(crud.conferencia.pendente).toBe(false)

    await crud.salvar()
    expect(servidor.criar).toHaveBeenLastCalledWith({ quantidade_recebida: '500', observacoes: 'Nota conferida' })
  })

  it('erro de validação depois da conferência fecha o quadro e mostra os campos', async () => {
    const servidor = api({})
    servidor.criar
      .mockRejectedValueOnce(conferirValores([quantidadeAlta]))
      .mockRejectedValueOnce(
        Object.assign(new Error('422'), {
          response: { status: 422, data: { errors: { numero_lote: ['Informe o número do lote.'] } } },
        }),
      )
    const crud = crudDoRecebimento(servidor)

    await crud.salvar()
    await crud.salvar()

    expect(crud.conferencia.pendente).toBe(false)
    expect(crud.erros).toEqual({ numero_lote: 'Informe o número do lote.' })
  })
})
