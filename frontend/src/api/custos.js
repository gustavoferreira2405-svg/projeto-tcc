import http from './http'

export const custosApi = {
  /** Comparativo do período: lotes paginados + resumo e agrupamento por produto. */
  comparativo: (params) => http.get('/custos', { params }).then((r) => r.data),

  /** Composição do custo de um lote específico. */
  doLote: (loteId) => http.get(`/custos/lote/${loteId}`).then((r) => r.data.data),
}

export default custosApi
