import http from './http'

export const recebimentosApi = {
  listar: (params) => http.get('/recebimentos', { params }).then((r) => r.data),
  obter: (id) => http.get(`/recebimentos/${id}`).then((r) => r.data.data),
  criar: (dados) => http.post('/recebimentos', dados).then((r) => r.data.data),
  atualizar: (id, dados) => http.put(`/recebimentos/${id}`, dados).then((r) => r.data.data),
  excluir: (id) => http.delete(`/recebimentos/${id}`),
  lerNfe: (arquivo) => {
    const dados = new FormData()
    dados.append('arquivo', arquivo)
    return http
      .post('/recebimentos/nfe/leitura', dados, { headers: { 'Content-Type': 'multipart/form-data' } })
      .then((r) => r.data.data)
  },
  importarNfe: (dados) => http.post('/recebimentos/nfe', dados).then((r) => r.data),
}

export const estoqueApi = {
  saldo: (params) => http.get('/estoque', { params }).then((r) => r.data),
  porLote: (params) => http.get('/estoque/lotes', { params }).then((r) => r.data.data),
  alertas: (params = {}) => http.get('/estoque/alertas', { params }).then((r) => r.data.data),
}
