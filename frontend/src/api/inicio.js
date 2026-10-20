import http from './http'

export const inicioApi = {
  obter: () => http.get('/inicio').then((r) => r.data.data),
}
