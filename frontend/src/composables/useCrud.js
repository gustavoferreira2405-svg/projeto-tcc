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
 * @param {Function} [opcoes.aoMudar]  chamado após salvar ou excluir com
 *   sucesso. As telas de cadastro usam para avisar o store de cadastros que
 *   as listas dos formulários ficaram desatualizadas.
 */
export function useCrud({ api, formVazio, rotuloItem, filtrosIniciais = {}, aoMudar = null }) {
  const itens = ref([])
  const paginacao = ref({ paginaAtual: 1, ultimaPagina: 1, total: 0 })
  const carregando = ref(false)
  const erroLista = ref('')

  // `filtrosIniciais` deixa cada tela acrescentar o que é próprio dela (o
  // perfil, em usuários), sem que o composable precise conhecer cada caso.
  const filtros = reactive({ busca: '', ativo: '', pagina: 1, ...filtrosIniciais })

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

  /**
   * Há algum filtro em uso. A lista vazia significa coisas diferentes nos dois
   * casos: sem filtro é "ainda não cadastrou nada", com filtro é "nada bate
   * com esta busca" — e dizer a primeira quando vale a segunda confunde.
   */
  const temFiltro = computed(() =>
    Object.entries(filtros).some(
      ([chave, valor]) => chave !== 'pagina' && valor !== '' && valor !== null,
    ),
  )

  async function carregar() {
    carregando.value = true
    erroLista.value = ''

    // Filtro em branco não vai para a URL: `?ativo=` seria interpretado
    // pelo back como "informado e vazio" em vez de "sem filtro".
    const parametros = { page: filtros.pagina }
    for (const [chave, valor] of Object.entries(filtros)) {
      if (chave !== 'pagina' && valor !== '' && valor !== null && valor !== undefined) {
        parametros[chave] = valor
      }
    }

    try {
      const resposta = await api.listar(parametros)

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
  // As chaves são fixadas uma vez, fora do watcher. Ler `filtros` inteiro
  // dentro do getter (com Object.entries) tornaria `pagina` uma dependência:
  // mudar de página dispararia este watcher, que reseta a página para 1, que
  // dispara o watcher de página — um laço de requisições sem fim.
  const chavesDeFiltro = Object.keys(filtros).filter((chave) => chave !== 'pagina')

  let debounce
  watch(
    () => chavesDeFiltro.map((chave) => filtros[chave]),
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
      aoMudar?.()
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
      aoMudar?.()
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
    temFiltro,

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
