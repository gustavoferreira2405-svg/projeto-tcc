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

  cliente: (clienteId) => http.get(`/rastreabilidade/cliente/${clienteId}`).then((r) => r.data.data),

  pdfDoLote: (codigoLote) =>
    http
      .get(`/rastreabilidade/lote/${encodeURIComponent(codigoLote)}/pdf`, { responseType: 'blob' })
      .then((r) => r.data),

  pdfDoPeriodo: (filtros) =>
    http.get('/rastreabilidade/periodo/pdf', { params: filtros, responseType: 'blob' }).then((r) => r.data),
}

export default rastreabilidadeApi
