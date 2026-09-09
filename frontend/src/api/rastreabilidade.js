import http from './http'

export const rastreabilidadeApi = {
  montante: (codigoLote) =>
    http.get(`/rastreabilidade/lote/${encodeURIComponent(codigoLote)}`).then((r) => r.data.data),

  jusante: (materiaPrimaId, loteMp) =>
    http
      .get('/rastreabilidade/jusante', {
        params: { materia_prima_id: materiaPrimaId, lote_mp: loteMp },
      })
      .then((r) => r.data.data),

  busca: (filtros) => http.get('/rastreabilidade/busca', { params: filtros }).then((r) => r.data),
}

export default rastreabilidadeApi
