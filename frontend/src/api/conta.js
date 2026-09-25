import http from './http'

export const contaApi = {
  opcoesDeCadastro: () => http.get('/auth/opcoes-de-cadastro').then((r) => r.data.data),
  registrar: (dados) => http.post('/auth/registrar', dados).then((r) => r.data),
  esqueciSenha: (email) => http.post('/auth/esqueci-senha', { email }).then((r) => r.data),
  redefinirSenha: (dados) => http.post('/auth/redefinir-senha', dados).then((r) => r.data),
  alterarSenha: (dados) => http.put('/auth/senha', dados).then((r) => r.data),
  atualizarPerfil: (dados) => http.put('/auth/perfil', dados).then((r) => r.data.data),
}

export const empresaApi = {
  obter: () => http.get('/empresa').then((r) => r.data.data),
  atualizar: (dados) => http.put('/empresa', dados).then((r) => r.data.data),
}

export async function buscarEnderecoPorCep(cep) {
  const digitos = String(cep ?? '').replace(/\D/g, '')
  if (digitos.length !== 8) return null

  const controle = new AbortController()
  const limite = setTimeout(() => controle.abort(), 4000)

  try {
    const resposta = await fetch(`https://viacep.com.br/ws/${digitos}/json/`, { signal: controle.signal })
    if (!resposta.ok) return null

    const dados = await resposta.json()
    if (dados.erro) return null

    return {
      logradouro: dados.logradouro || '',
      bairro: dados.bairro || '',
      municipio: dados.localidade || '',
      uf: dados.uf || '',
    }
  } catch {
    return null
  } finally {
    clearTimeout(limite)
  }
}
