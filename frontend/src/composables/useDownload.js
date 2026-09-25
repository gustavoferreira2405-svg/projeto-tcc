export function salvarArquivo(conteudo, nomeDoArquivo) {
  const url = URL.createObjectURL(conteudo)
  const link = document.createElement('a')
  link.href = url
  link.download = nomeDoArquivo
  document.body.appendChild(link)
  link.click()
  link.remove()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}

export async function mensagemDeErroEmArquivo(erro, padrao) {
  const corpo = erro.response?.data
  if (corpo instanceof Blob) {
    try {
      return JSON.parse(await corpo.text()).message ?? padrao
    } catch {
      return padrao
    }
  }
  if (erro.code === 'ERR_NETWORK') return 'Sem conexão com o servidor. Verifique se a API está no ar.'
  return padrao
}
