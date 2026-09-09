import http from './http'

export const usuariosApi = {
  listar: (params) => http.get('/usuarios', { params }).then((r) => r.data),
  obter: (id) => http.get(`/usuarios/${id}`).then((r) => r.data.data),
  criar: (dados) => http.post('/usuarios', dados).then((r) => r.data.data),
  atualizar: (id, dados) => http.put(`/usuarios/${id}`, dados).then((r) => r.data.data),
  excluir: (id) => http.delete(`/usuarios/${id}`),
}

export const auditoriaApi = {
  listar: (params) => http.get('/auditoria', { params }).then((r) => r.data),
}
