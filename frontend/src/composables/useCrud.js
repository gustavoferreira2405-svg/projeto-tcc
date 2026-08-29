import { computed, reactive, ref, watch } from 'vue'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'

/**
 * Lógica compartilhada pelas três telas de cadastro: listar com filtros,
 * paginar, abrir formulário de criação/edição, salvar e excluir.
 *
 * As telas ficam responsáveis apenas pelo que é próprio de cada cadastro —
 * as colunas da tabela e os campos do formulário.
 *
 * @param {object} opcoes
 * @param {object} opcoes.api          cliente REST (produtosApi, etc.)
 * @param {Function} opcoes.formVazio  devolve o objeto inicial do formulário
 * @param {string} opcoes.rotuloItem   nome singular, usado nas mensagens
 */
export function useCrud({ api, formVazio, rotuloItem }) {
  const itens = ref([])
  const paginacao = ref({ paginaAtual: 1, ultimaPagina: 1, total: 0 })
  const carregando = ref(false)
  const erroLista = ref('')

  const filtros = reactive({ busca: '', ativo: '', pagina: 1 })

  // Estado do formulário
  const modalAberto = ref(false)
  const editando = ref(null)
  const form = ref(formVazio())
  const erros = ref({})
  const erroForm = ref('')
  const salvando = ref(false)

  // Estado da exclusão
  const itemParaExcluir = ref(null)
  const excluindo = ref(false)
  const erroExclusao = ref('')

  const tituloForm = computed(() =>
    editando.value ? `Editar ${rotuloItem}` : `Novo ${rotuloItem}`,
  )

  async function carregar() {
    carregando.value = true
    erroLista.value = ''

    try {
      const resposta = await api.listar({
        busca: filtros.busca || undefined,
        ativo: filtros.ativo === '' ? undefined : filtros.ativo,
        page: filtros.pagina,
      })

      itens.value = resposta.data
      paginacao.value = {
        paginaAtual: resposta.meta.current_page,
        ultimaPagina: resposta.meta.last_page,
        total: resposta.meta.total,
      }
    } catch (erro) {
      erroLista.value = mensagemDeErro(erro, 'Não foi possível carregar a lista.')
      itens.value = []
    } finally {
      carregando.value = false
    }
  }

  // Digitar na busca ou trocar o filtro volta para a primeira página:
  // permanecer na página 5 de um resultado que agora tem 1 página traria vazio.
  let debounce
  watch(
    () => [filtros.busca, filtros.ativo],
    () => {
      clearTimeout(debounce)
      debounce = setTimeout(() => {
        filtros.pagina = 1
        carregar()
      }, 350)
    },
  )

  watch(
    () => filtros.pagina,
    () => carregar(),
  )

  function abrirCriacao() {
    editando.value = null
    form.value = formVazio()
    erros.value = {}
    erroForm.value = ''
    modalAberto.value = true
  }

  function abrirEdicao(item) {
    editando.value = item
    form.value = { ...formVazio(), ...item }
    erros.value = {}
    erroForm.value = ''
    modalAberto.value = true
  }

  function fecharModal() {
    modalAberto.value = false
    editando.value = null
  }

  async function salvar() {
    salvando.value = true
    erros.value = {}
    erroForm.value = ''

    try {
      if (editando.value) {
        await api.atualizar(editando.value.id, form.value)
      } else {
        await api.criar(form.value)
      }
      fecharModal()
      await carregar()
      return true
    } catch (erro) {
      erros.value = errosDeValidacao(erro)
      if (!Object.keys(erros.value).length) {
        erroForm.value = mensagemDeErro(erro, 'Não foi possível salvar.')
      }
      return false
    } finally {
      salvando.value = false
    }
  }

  function pedirExclusao(item) {
    itemParaExcluir.value = item
    erroExclusao.value = ''
  }

  function cancelarExclusao() {
    itemParaExcluir.value = null
    erroExclusao.value = ''
  }

  async function confirmarExclusao() {
    excluindo.value = true
    erroExclusao.value = ''

    try {
      await api.excluir(itemParaExcluir.value.id)
      itemParaExcluir.value = null
      await carregar()
    } catch (erro) {
      // A API devolve 422 com a explicação quando o registro já tem histórico.
      const porCampo = Object.values(errosDeValidacao(erro))
      erroExclusao.value = porCampo[0] || mensagemDeErro(erro, 'Não foi possível excluir.')
    } finally {
      excluindo.value = false
    }
  }

  // reactive() e nao um objeto simples: refs aninhados em objeto comum NAO
  // sao desembrulhados no template, entao crud.itens chegaria como Ref.
  return reactive({
    itens,
    paginacao,
    carregando,
    erroLista,
    filtros,
    carregar,

    modalAberto,
    editando,
    form,
    erros,
    erroForm,
    salvando,
    tituloForm,
    abrirCriacao,
    abrirEdicao,
    fecharModal,
    salvar,

    itemParaExcluir,
    excluindo,
    erroExclusao,
    pedirExclusao,
    cancelarExclusao,
    confirmarExclusao,
  })
}
