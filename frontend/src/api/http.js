import axios from 'axios'

/**
 * Cliente HTTP único da aplicação.
 *
 * Em desenvolvimento VITE_API_URL fica vazia e o proxy do Vite repassa /api
 * para o Laravel. Em produção basta apontar a variável para o domínio da API.
 */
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

// Anexa o token Sanctum a cada requisição
http.interceptors.request.use((config) => {
  const token = lerToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

/**
 * Callback chamado quando a API responde 401, para que a store de
 * autenticação encerre a sessão. Registrado em main.js e mantido aqui para
 * não criar dependência circular entre o cliente HTTP e a store.
 */
let aoPerderSessao = () => {}

export function registrarPerdaDeSessao(callback) {
  aoPerderSessao = callback
}

http.interceptors.response.use(
  (resposta) => resposta,
  (erro) => {
    if (erro.response?.status === 401) {
      limparToken()
      aoPerderSessao()
    }
    return Promise.reject(erro)
  },
)

/**
 * Extrai uma mensagem legível de um erro do Axios.
 * O operador não deve ver "Request failed with status code 422".
 */
export function mensagemDeErro(erro, padrao = 'Não foi possível concluir a operação.') {
  if (erro.response?.data?.message) {
    return erro.response.data.message
  }
  if (erro.code === 'ERR_NETWORK') {
    return 'Sem conexão com o servidor. Verifique se a API está no ar.'
  }
  return padrao
}

/**
 * Devolve os erros de validação por campo (respostas 422 do Laravel),
 * já achatados para uma mensagem por campo.
 */
export function errosDeValidacao(erro) {
  const errors = erro.response?.data?.errors
  if (!errors) return {}

  return Object.fromEntries(Object.entries(errors).map(([campo, lista]) => [campo, lista[0]]))
}

export default http
