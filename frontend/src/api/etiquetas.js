import http from './http'

let folhaGuardada = null

export const etiquetasApi = {
  folha: async () => {
    folhaGuardada ??= await http.get('/etiquetas/folha').then((r) => r.data.data)
    return folhaGuardada
  },

  imprimir: (tipo, itens, inicio) =>
    http.post(`/etiquetas/${tipo}`, { itens, inicio }, { responseType: 'blob' }).then((r) => r.data),

  ler: (parametros) => http.get('/etiquetas/leitura', { params: parametros }).then((r) => r.data),
}

export default etiquetasApi
