import { computed, ref, watch } from 'vue'

const CAMPOS_DA_REGRA = {
  quantidade: ['quantidade_recebida', 'materia_prima_id'],
  preco: ['custo_unitario', 'materia_prima_id'],
  validade: ['data_validade', 'data_recebimento', 'materia_prima_id'],
  rendimento: ['quantidade_produzida', 'produto_id', 'data_fabricacao', 'materias_primas'],
}

export function avisosDaConferencia(erro) {
  const dados = erro?.response?.status === 422 ? erro.response.data : null
  return dados?.motivo === 'conferir_valores' && Array.isArray(dados.avisos) ? dados.avisos : null
}

/**
 * @param {Function} formulario devolve o objeto do formulário que a conferência acompanha
 */
export function useConferencia(formulario) {
  const avisos = ref([])
  const pendente = computed(() => avisos.value.length > 0)
  let retrato = ''

  const camposDoAviso = (aviso) => CAMPOS_DA_REGRA[String(aviso.codigo).split('_')[0]] ?? [aviso.campo]

  function valoresAvisados() {
    const dados = formulario() ?? {}
    const campos = [...new Set(avisos.value.flatMap(camposDoAviso))]
    return JSON.stringify(campos.map((campo) => dados[campo] ?? null))
  }

  function receber(erro) {
    const lista = avisosDaConferencia(erro)
    if (!lista) return false
    avisos.value = lista
    retrato = valoresAvisados()
    return true
  }

  function confirmacao() {
    return pendente.value ? { avisos_confirmados: avisos.value.map((aviso) => aviso.codigo) } : {}
  }

  function limpar() {
    avisos.value = []
    retrato = ''
  }

  watch(
    formulario,
    () => {
      if (pendente.value && valoresAvisados() !== retrato) limpar()
    },
    { deep: true },
  )

  return { avisos, pendente, receber, confirmacao, limpar }
}
