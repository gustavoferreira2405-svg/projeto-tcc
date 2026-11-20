import { computed, reactive, ref, watch } from 'vue'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import { useConferencia } from '@/composables/useConferencia'
import { useAvisosStore } from '@/stores/avisos'

/**
 * @param {object} opcoes
 * @param {object} opcoes.api          cliente REST (produtosApi, etc.)
 * @param {Function} opcoes.formVazio  devolve o objeto inicial do formulário
 * @param {string} opcoes.rotuloItem   nome singular, usado nas mensagens
 * @param {string} [opcoes.tituloNovo] título da janela de cadastro; o padrão é "Novo {rotuloItem}"
 * @param {Function} [opcoes.aoMudar]  chamado após salvar ou excluir com sucesso
 * @param {Function} [opcoes.aoCriar]  recebe o registro criado; a tela mostra a confirmação no lugar do aviso
 * @param {Function} [opcoes.descreverItem] texto do registro nos avisos; o padrão é o nome
 */
export function useCrud({
  api,
  formVazio,
  rotuloItem,
  tituloNovo = `Novo ${rotuloItem}`,
  filtrosIniciais = {},
  aoMudar = null,
  aoCriar = null,
  descreverItem = (item) => item?.nome ?? item?.name ?? '',
}) {
  const avisos = useAvisosStore()
  const itens = ref([])
  const paginacao = ref({ paginaAtual: 1, ultimaPagina: 1, total: 0 })
  const meta = ref({})
  const carregando = ref(false)
  const erroLista = ref('')

  const filtros = reactive({ busca: '', ativo: '', pagina: 1, ...filtrosIniciais })

  const modalAberto = ref(false)
  const editando = ref(null)
  const form = ref(formVazio())
  const erros = ref({})
  const erroForm = ref('')
  const salvando = ref(false)
  const conferencia = useConferencia(() => form.value)

  const itemParaExcluir = ref(null)
  const excluindo = ref(false)
  const erroExclusao = ref('')

  const tituloForm = computed(() =>
    editando.value ? `Editar ${rotuloItem}` : tituloNovo,
  )

  const temFiltro = computed(() =>
    Object.entries(filtros).some(
      ([chave, valor]) => chave !== 'pagina' && valor !== '' && valor !== null,
    ),
  )

  function limparFiltros() {
    Object.assign(filtros, { busca: '', ativo: '', pagina: 1, ...filtrosIniciais })
  }

  async function carregar() {
    carregando.value = true
    erroLista.value = ''

    const parametros = { page: filtros.pagina }
    for (const [chave, valor] of Object.entries(filtros)) {
      if (chave !== 'pagina' && valor !== '' && valor !== null && valor !== undefined) {
        parametros[chave] = valor
      }
    }

    try {
      const resposta = await api.listar(parametros)

      itens.value = resposta.data
      meta.value = resposta.meta ?? {}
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
    conferencia.limpar()
    modalAberto.value = true
  }

  function abrirEdicao(item) {
    editando.value = item
    form.value = { ...formVazio(), ...item }
    erros.value = {}
    erroForm.value = ''
    conferencia.limpar()
    modalAberto.value = true
  }

  function fecharModal() {
    modalAberto.value = false
    editando.value = null
    conferencia.limpar()
  }

  async function salvar() {
    salvando.value = true
    erros.value = {}
    erroForm.value = ''

    try {
      const eraEdicao = Boolean(editando.value)
      const dados = { ...form.value, ...conferencia.confirmacao() }
      const salvo = eraEdicao
        ? await api.atualizar(editando.value.id, dados)
        : await api.criar(dados)
      const descricao = descreverItem(salvo) || descreverItem(form.value)
      const confirmarNaTela = !eraEdicao && aoCriar !== null
      fecharModal()
      if (!confirmarNaTela) {
        avisos.avisar(comDescricao(eraEdicao ? 'Alterações salvas' : 'Cadastro concluído', descricao))
      }
      await carregar()
      aoMudar?.()
      if (confirmarNaTela) aoCriar(salvo)
      return true
    } catch (erro) {
      if (conferencia.receber(erro)) return false
      conferencia.limpar()
      erros.value = errosDeValidacao(erro)
      if (!Object.keys(erros.value).length) {
        erroForm.value = mensagemDeErro(erro, 'Não foi possível salvar.')
      }
      return false
    } finally {
      salvando.value = false
    }
  }

  function comDescricao(inicio, descricao) {
    return descricao ? `${inicio}: ${descricao}.` : `${inicio}.`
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
      const descricao = descreverItem(itemParaExcluir.value)
      const resposta = await api.excluir(itemParaExcluir.value.id)
      itemParaExcluir.value = null
      avisos.avisar(resposta?.data?.mensagem ?? comDescricao('Excluído', descricao))
      await carregar()
      aoMudar?.()
    } catch (erro) {
      const porCampo = Object.values(errosDeValidacao(erro))
      erroExclusao.value = porCampo[0] || mensagemDeErro(erro, 'Não foi possível excluir.')
    } finally {
      excluindo.value = false
    }
  }

  return reactive({
    itens,
    paginacao,
    meta,
    carregando,
    erroLista,
    filtros,
    carregar,
    temFiltro,
    limparFiltros,

    modalAberto,
    editando,
    form,
    erros,
    erroForm,
    salvando,
    conferencia,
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
