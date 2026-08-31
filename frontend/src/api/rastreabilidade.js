import http from './http'

export const rastreabilidadeApi = {
  /** Montante: do lote de produção até a origem da matéria-prima. */
  montante: (codigoLote) =>
    http.get(`/rastreabilidade/lote/${encodeURIComponent(codigoLote)}`).then((r) => r.data.data),

  /**
   * Jusante: de um lote de matéria-prima até todos os lotes que o consumiram.
   * O lote de origem vai por query string porque números reais costumam ter
   * barra ("123/2026"), que quebraria o casamento da rota.
   */
  jusante: (materiaPrimaId, loteMp) =>
    http
      .get('/rastreabilidade/jusante', {
        params: { materia_prima_id: materiaPrimaId, lote_mp: loteMp },
      })
      .then((r) => r.data.data),

  /** Busca livre nas linhas de consumo, para achar o ponto de partida. */
  busca: (filtros) => http.get('/rastreabilidade/busca', { params: filtros }).then((r) => r.data),
}

export default rastreabilidadeApi
