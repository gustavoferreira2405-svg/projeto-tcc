import http from './http'

export const custosApi = {
  comparativo: (params) => http.get('/custos', { params }).then((r) => r.data),

  doLote: (loteId) => http.get(`/custos/lote/${loteId}`).then((r) => r.data.data),
}

export default custosApi
