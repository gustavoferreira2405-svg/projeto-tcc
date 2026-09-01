import http from './http'

export const recebimentosApi = {
  listar: (params) => http.get('/recebimentos', { params }).then((r) => r.data),
  obter: (id) => http.get(`/recebimentos/${id}`).then((r) => r.data.data),
  criar: (dados) => http.post('/recebimentos', dados).then((r) => r.data.data),
  atualizar: (id, dados) => http.put(`/recebimentos/${id}`, dados).then((r) => r.data.data),
  excluir: (id) => http.delete(`/recebimentos/${id}`),
}

export const estoqueApi = {
  /** Saldo por matéria-prima: recebido − consumido. */
  saldo: (params) => http.get('/estoque', { params }).then((r) => r.data),
  /** Saldo lote a lote: de qual entrega ainda há sobra e qual vence antes. */
  porLote: (params) => http.get('/estoque/lotes', { params }).then((r) => r.data.data),
  /** O que exige atenção agora. */
  alertas: () => http.get('/estoque/alertas').then((r) => r.data.data),
}
