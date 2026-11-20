import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api/cadastros', () => ({
  produtosApi: { listar: vi.fn(), criar: vi.fn(), atualizar: vi.fn(), excluir: vi.fn(), obter: vi.fn() },
  opcoesApi: { obter: vi.fn(async () => ({ unidades_medida: [{ valor: 'kg', rotulo: 'Quilograma (kg)' }], niveis: [] })) },
}))

import { produtosApi } from '@/api/cadastros'
import { useAuthStore } from '@/stores/auth'
import ProdutosView from '@/views/cadastros/ProdutosView.vue'

const manga = {
  id: 1,
  nome: 'Polpa de Manga',
  unidade_medida: 'kg',
  descricao: null,
  ativo: true,
  destaque: false,
  saiu_recente: { quantidade: '320.0000', expedicoes: 12 },
  total_lotes: 4,
  acoes: { editar: true, excluir: false },
}

const caju = {
  ...manga,
  id: 2,
  nome: 'Polpa de Caju',
  destaque: true,
  saiu_recente: { quantidade: '0.0000', expedicoes: 0 },
}

let tela

const texto = (elemento) => elemento.text().replace(/\s+/g, ' ').trim()

function listar(emUso = 3) {
  produtosApi.listar.mockResolvedValue({
    data: [caju, manga],
    meta: { current_page: 1, last_page: 1, total: 2, destaques: { em_uso: emUso, limite: 10 }, dias_do_que_saiu: 90 },
  })
}

async function abrir() {
  useAuthStore().usuario = { permissoes: ['cadastros.consultar', 'cadastros.gerenciar'] }
  const router = createRouter({
    history: createMemoryHistory(),
    routes: [{ path: '/cadastros/produtos', name: 'cadastros.produtos', component: ProdutosView }],
  })
  router.push('/cadastros/produtos')
  await router.isReady()
  tela = mount(ProdutosView, {
    attachTo: document.body,
    global: { plugins: [router], stubs: { teleport: true } },
  })
  await flushPromises()
}

async function editar(nome) {
  await tela.get(`button[aria-label="Editar produto ${nome}"]`).trigger('click')
  await flushPromises()
}

const caixa = () => tela.get('#produto-destaque')
const ajuda = () => texto(tela.get('#produto-destaque-ajuda'))

beforeEach(() => {
  setActivePinia(createPinia())
  listar()
})

afterEach(() => {
  tela?.unmount()
  document.body.innerHTML = ''
  vi.clearAllMocks()
})

describe('Destacar no painel, no cadastro do produto', () => {
  it('a tabela marca com texto os produtos em destaque', async () => {
    await abrir()

    const linhas = tela.findAll('tbody tr')
    expect(texto(linhas[0])).toContain('Polpa de Caju em destaque')
    expect(texto(linhas[1])).not.toContain('em destaque')
  })

  it('ao lado da caixa, mostra o que saiu nos últimos 90 dias e os lugares em uso', async () => {
    await abrir()
    await editar('Polpa de Manga')

    expect(caixa().element.checked).toBe(false)
    expect(caixa().attributes('aria-describedby')).toBe('produto-destaque-ajuda')
    expect(tela.get('label[for="produto-destaque"]').text()).toBe('Destacar no painel')
    expect(ajuda()).toBe(
      'Entra primeiro nos gráficos do painel. Saíram 320 kg em 12 expedições nos últimos 90 dias. 3 de 10 lugares do painel em uso.',
    )

    tela.findComponent({ name: 'ModalDialogo' }).vm.$emit('fechar')
    await flushPromises()
    await editar('Polpa de Caju')

    expect(caixa().element.checked).toBe(true)
    expect(ajuda()).toContain('Nenhuma expedição nos últimos 90 dias.')
  })

  it('com os 10 lugares em uso, explica como abrir lugar, e o erro do servidor aparece junto da caixa e no resumo', async () => {
    listar(10)
    produtosApi.atualizar.mockRejectedValue(
      Object.assign(new Error('422'), {
        response: {
          status: 422,
          data: {
            message: 'Já há 10 produtos em destaque.',
            errors: { destaque: ['Já há 10 produtos em destaque, o máximo que cabe no painel. Tire o destaque de um deles antes de marcar este.'] },
          },
        },
      }),
    )
    await abrir()
    await editar('Polpa de Manga')

    expect(ajuda()).toContain('Os 10 lugares do painel estão em uso: tire o destaque de outro produto para marcar este.')

    await caixa().setValue(true)
    await tela.get('#form-produto').trigger('submit')
    await flushPromises()

    expect(produtosApi.atualizar).toHaveBeenCalledWith(1, expect.objectContaining({ destaque: true }))
    expect(texto(tela.get('.campo-destaque .campo__erro'))).toContain('Já há 10 produtos em destaque')
    expect(caixa().attributes('aria-invalid')).toBe('true')
    expect(texto(tela.get('.resumo-erros'))).toContain('Destacar no painel')
  })

  it('desmarcar Produto ativo tira e trava o destaque', async () => {
    await abrir()
    await editar('Polpa de Caju')

    const ativo = tela.findAll('input[type="checkbox"]').find((entrada) => entrada.element.id !== 'produto-destaque')
    await ativo.setValue(false)

    expect(caixa().element.checked).toBe(false)
    expect(caixa().attributes('disabled')).toBeDefined()
    expect(ajuda()).toBe('Produto inativo não fica em destaque.')
  })
})
