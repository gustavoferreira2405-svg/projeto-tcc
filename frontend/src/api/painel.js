import http from './http'

export const painelApi = {
  indicadores: (params) => http.get('/indicadores', { params }).then((r) => r.data),

  series: (params) => http.get('/indicadores/series', { params }).then((r) => r.data),

  comparativo: (params) => http.get('/indicadores/comparativo', { params }).then((r) => r.data),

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
