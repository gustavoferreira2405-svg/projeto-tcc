import { recursoRest } from './cadastros'
import http from './http'

export const expedicoesApi = recursoRest('/expedicoes')

export const produtoAcabadoApi = {
  lotesComSaldo: (params = {}) => http.get('/estoque/produtos', { params }).then((r) => r.data),
}
