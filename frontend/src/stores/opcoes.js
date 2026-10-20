import { defineStore } from 'pinia'
import { ref } from 'vue'

import { opcoesApi } from '@/api/cadastros'

export const useOpcoesStore = defineStore('opcoes', () => {
  const unidadesMedida = ref([])
  const niveis = ref([])
  const carregado = ref(false)

  let promessaEmAndamento = null

  async function carregar() {
    if (carregado.value) return
    if (promessaEmAndamento) return promessaEmAndamento

    promessaEmAndamento = opcoesApi
      .obter()
      .then((dados) => {
        unidadesMedida.value = dados.unidades_medida
        niveis.value = dados.niveis
        carregado.value = true
      })
      .finally(() => {
        promessaEmAndamento = null
      })

    return promessaEmAndamento
  }

  return { unidadesMedida, niveis, carregado, carregar }
})
