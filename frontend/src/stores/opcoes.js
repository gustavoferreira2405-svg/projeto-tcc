import { defineStore } from 'pinia'
import { ref } from 'vue'

import { opcoesApi } from '@/api/cadastros'

/**
 * Listas controladas do domínio (unidades de medida, tipos de custo, perfis).
 *
 * Vêm da API, e não de constantes no front, para que front e back nunca
 * discordem sobre quais valores são aceitos — a origem é o mesmo enum PHP
 * usado na validação. Carregado uma vez por sessão.
 */
export const useOpcoesStore = defineStore('opcoes', () => {
  const unidadesMedida = ref([])
  const tiposCusto = ref([])
  const perfis = ref([])
  const carregado = ref(false)

  let promessaEmAndamento = null

  async function carregar() {
    if (carregado.value) return
    // Várias telas podem pedir ao mesmo tempo; uma requisição basta.
    if (promessaEmAndamento) return promessaEmAndamento

    promessaEmAndamento = opcoesApi
      .obter()
      .then((dados) => {
        unidadesMedida.value = dados.unidades_medida
        tiposCusto.value = dados.tipos_custo
        perfis.value = dados.perfis
        carregado.value = true
      })
      .finally(() => {
        promessaEmAndamento = null
      })

    return promessaEmAndamento
  }

  return { unidadesMedida, tiposCusto, perfis, carregado, carregar }
})
