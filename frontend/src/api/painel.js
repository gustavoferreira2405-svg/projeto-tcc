import http from './http'

export const painelApi = {
  indicadores: (params) => http.get('/indicadores', { params }).then((r) => r.data),

  series: (params) => http.get('/indicadores/series', { params }).then((r) => r.data),

  comparativo: (params) => http.get('/indicadores/comparativo', { params }).then((r) => r.data),

  arquivo: async (caminho, params, nomePadrao) => {
    const resposta = await http.get(caminho, { params, responseType: 'blob' })

    const nome =
      /filename="?([^";]+)"?/i.exec(resposta.headers['content-disposition'] ?? '')?.[1]?.trim() ??
      nomePadrao

    return { conteudo: resposta.data, nome }
  },

  relatorio: (tipo, params) => http.get(`/relatorios/${tipo}`, { params }).then((r) => r.data),
}

export default painelApi
