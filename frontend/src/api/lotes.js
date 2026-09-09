import http from './http'

export const lotesApi = {
  listar: (params) => http.get('/lotes', { params }).then((r) => r.data),
  obter: (id) => http.get(`/lotes/${id}`).then((r) => r.data.data),
  criar: (dados) => http.post('/lotes', dados).then((r) => r.data.data),
  atualizar: (id, dados) => http.put(`/lotes/${id}`, dados).then((r) => r.data.data),
  excluir: (id) => http.delete(`/lotes/${id}`),

  proximoCodigo: (produtoId, dataFabricacao) =>
    http
      .get('/lotes/proximo-codigo', {
        params: { produto_id: produtoId, data_fabricacao: dataFabricacao },
      })
      .then((r) => r.data.data),
}

export default lotesApi
