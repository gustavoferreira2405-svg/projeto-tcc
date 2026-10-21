import { reactive } from 'vue'

export function useEscolhidas(buscar, paraOpcao) {
  const opcoes = reactive(new Map())
  const preenchido = (valor) => valor !== '' && valor !== null && valor !== undefined

  function opcao(valor) {
    return preenchido(valor) ? (opcoes.get(String(valor)) ?? null) : null
  }

  function registro(valor) {
    return opcao(valor)?.dados ?? null
  }

  function guardar(escolhida) {
    if (escolhida?.dados) opcoes.set(String(escolhida.valor), escolhida)
  }

  function guardarRegistro(dados) {
    if (dados) guardar(paraOpcao(dados))
  }

  async function carregar(valores) {
    const faltam = [...new Set(valores.filter(preenchido).map(String))].filter((valor) => !opcoes.has(valor))
    const respostas = await Promise.all(faltam.map((id) => buscar('', { id })))
    respostas.flatMap((resposta) => resposta.opcoes).forEach(guardar)
  }

  return { opcao, registro, guardar, guardarRegistro, carregar }
}
