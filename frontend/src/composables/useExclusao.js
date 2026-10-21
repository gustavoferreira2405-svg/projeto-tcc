import { ref } from 'vue'

import { mensagemDeErro } from '@/api/http'
import { useAvisosStore } from '@/stores/avisos'

export function useExclusao({ excluir, mensagemDeSucesso, aoExcluir }) {
  const alvo = ref(null)
  const erro = ref('')
  const excluindo = ref(false)

  function pedir(item) {
    alvo.value = item
    erro.value = ''
  }

  function cancelar() {
    alvo.value = null
    erro.value = ''
  }

  async function confirmar() {
    if (!alvo.value || excluindo.value) return
    excluindo.value = true
    erro.value = ''
    try {
      await excluir(alvo.value)
      useAvisosStore().avisar(mensagemDeSucesso(alvo.value))
      alvo.value = null
      await aoExcluir?.()
    } catch (e) {
      erro.value = mensagemDeErro(e, 'Não foi possível excluir.')
    } finally {
      excluindo.value = false
    }
  }

  return { alvo, erro, excluindo, pedir, cancelar, confirmar }
}
