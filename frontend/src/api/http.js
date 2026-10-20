import axios from 'axios'

const http = axios.create({
  baseURL: `${import.meta.env.VITE_API_URL ?? ''}/api`,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

const CHAVE_TOKEN = 'agro.token'

export function lerToken() {
  return localStorage.getItem(CHAVE_TOKEN)
}

export function guardarToken(token) {
  localStorage.setItem(CHAVE_TOKEN, token)
}

export function limparToken() {
  localStorage.removeItem(CHAVE_TOKEN)
}

http.interceptors.request.use((config) => {
  const token = lerToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

let aoPerderSessao = () => {}
let aoNegarAcesso = () => {}

export function registrarPerdaDeSessao(callback) {
  aoPerderSessao = callback
}

export function registrarAcessoNegado(callback) {
  aoNegarAcesso = callback
}

export const MENSAGEM_SEM_PERMISSAO = 'Você não tem permissão para esta ação.'

http.interceptors.response.use(
  (resposta) => resposta,
  (erro) => {
    if (erro.response?.status === 401) {
      limparToken()
      aoPerderSessao()
    }
    if (erro.response?.status === 403) {
      aoNegarAcesso(erro.response.data?.message || MENSAGEM_SEM_PERMISSAO)
    }
    return Promise.reject(erro)
  },
)

export function mensagemDeErro(erro, padrao = 'Não foi possível concluir a operação.') {
  if (erro.response?.data?.message) {
    return erro.response.data.message
  }
  if (erro.code === 'ERR_NETWORK') {
    return 'Sem conexão com o servidor. Verifique se a API está no ar.'
  }
  return padrao
}

export function errosDeValidacao(erro) {
  const errors = erro.response?.data?.errors
  if (!errors) return {}

  return Object.fromEntries(Object.entries(errors).map(([campo, lista]) => [campo, lista[0]]))
}

export default http
