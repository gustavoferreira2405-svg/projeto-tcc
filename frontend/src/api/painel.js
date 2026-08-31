import http from './http'

export const painelApi = {
  /** Os 6 indicadores do período. */
  indicadores: (params) => http.get('/indicadores', { params }).then((r) => r.data),

  /** Série temporal para o gráfico de linha. */
  series: (params) => http.get('/indicadores/series', { params }).then((r) => r.data),

  /** Comparativo para o gráfico de barras. */
  comparativo: (params) => http.get('/indicadores/comparativo', { params }).then((r) => r.data),

  /**
   * Baixa o relatório em CSV.
   *
   * Passa pelo Axios, e não por um <a href> direto: a API exige o token no
   * cabeçalho Authorization, que um link comum não envia — o download voltaria
   * 401. O arquivo chega como blob e é salvo por um link temporário.
   */
  baixarCsv: async (tipo, params) => {
    const resposta = await http.get(`/relatorios/${tipo}`, {
      params: { ...params, formato: 'csv' },
      responseType: 'blob',
    })

    const nomeArquivo =
      /filename=([^;]+)/i.exec(resposta.headers['content-disposition'] ?? '')?.[1]?.trim() ??
      `relatorio-${tipo}.csv`

    const url = URL.createObjectURL(resposta.data)
    const link = document.createElement('a')
    link.href = url
    link.download = nomeArquivo.replace(/^"|"$/g, '')
    document.body.appendChild(link)
    link.click()
    link.remove()
    URL.revokeObjectURL(url)
  },

  relatorio: (tipo, params) => http.get(`/relatorios/${tipo}`, { params }).then((r) => r.data),
}

export default painelApi
