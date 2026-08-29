import http from './http'

/**
 * Fábrica de clientes REST. Os três cadastros expõem exatamente o mesmo
 * contrato, então descrevê-lo uma vez evita triplicar o mesmo código.
 */
function recursoRest(caminho) {
  return {
    listar: (params) => http.get(caminho, { params }).then((r) => r.data),
    obter: (id) => http.get(`${caminho}/${id}`).then((r) => r.data.data),
    criar: (dados) => http.post(caminho, dados).then((r) => r.data.data),
    atualizar: (id, dados) => http.put(`${caminho}/${id}`, dados).then((r) => r.data.data),
    excluir: (id) => http.delete(`${caminho}/${id}`),
  }
}

export const produtosApi = recursoRest('/produtos')
export const materiasPrimasApi = recursoRest('/materias-primas')
export const fornecedoresApi = recursoRest('/fornecedores')

export const opcoesApi = {
  obter: () => http.get('/opcoes').then((r) => r.data.data),
}
