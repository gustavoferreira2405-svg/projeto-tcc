import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import { estoqueApi } from '@/api/estoque'
import { mensagemDeErro } from '@/api/http'

const CHAVE_DIAS = 'agro.diasDeAlerta'
const PRAZOS = [7, 15, 30, 60]
const PRAZO_PADRAO = 30
const INTERVALO_MINIMO = 30_000
const ROTAS_QUE_MEXEM_NO_ESTOQUE = /\/(recebimentos|lotes|expedicoes|materias-primas)\b/

function lerPrazo() {
  try {
    const valor = Number(localStorage.getItem(CHAVE_DIAS))
    return PRAZOS.includes(valor) ? valor : PRAZO_PADRAO
  } catch {
    return PRAZO_PADRAO
  }
}

function gravarPrazo(valor) {
  try {
    localStorage.setItem(CHAVE_DIAS, String(valor))
  } catch {
    return
  }
}

export const useAlertasStore = defineStore('alertas', () => {
  const dados = ref(null)
  const dias = ref(lerPrazo())
  const erro = ref('')
  const desatualizado = ref(true)
  let ultimaBusca = 0
  let emAndamento = null

  const total = computed(() => dados.value?.total ?? 0)

  const itens = computed(() => {
    if (!dados.value) return []

    const repor = dados.value.abaixo_do_minimo.map((dado) => ({
      chave: `min-${dado.materia_prima_id}`,
      tipo: 'repor',
      gravidade: 1,
      dias: null,
      dado,
    }))

    const materiaPrima = dados.value.vencendo.map((dado) => ({
      chave: `mp-${dado.recebimento_id}`,
      tipo: dado.dias_para_vencer < 0 ? 'descartar' : 'usar',
      origem: 'materia_prima',
      gravidade: dado.dias_para_vencer < 0 ? 0 : 2,
      dias: dado.dias_para_vencer,
      dado,
    }))

    const produto = (dados.value.produto_vencendo ?? []).map((dado) => ({
      chave: `pa-${dado.lote_id}`,
      tipo: dado.dias_para_vencer < 0 ? 'descartar' : 'expedir',
      origem: 'produto',
      gravidade: dado.dias_para_vencer < 0 ? 0 : 2,
      dias: dado.dias_para_vencer,
      dado,
    }))

    return [...repor, ...materiaPrima, ...produto].sort(
      (a, b) => a.gravidade - b.gravidade || (a.dias ?? 0) - (b.dias ?? 0),
    )
  })

  async function atualizar({ forcar = false } = {}) {
    const recente = Date.now() - ultimaBusca < INTERVALO_MINIMO
    if (!forcar && !desatualizado.value && recente) return
    if (emAndamento) return emAndamento

    emAndamento = estoqueApi
      .alertas({ dias: dias.value })
      .then((resposta) => {
        dados.value = resposta
        erro.value = ''
        desatualizado.value = false
        ultimaBusca = Date.now()
      })
      .catch((e) => {
        erro.value = mensagemDeErro(e, 'Não foi possível atualizar os alertas.')
      })
      .finally(() => {
        emAndamento = null
      })

    return emAndamento
  }

  function definirPrazo(valor) {
    dias.value = valor
    gravarPrazo(valor)
    return atualizar({ forcar: true })
  }

  function observarGravacao(config) {
    const metodo = (config?.method ?? 'get').toLowerCase()
    if (metodo !== 'get' && ROTAS_QUE_MEXEM_NO_ESTOQUE.test(config?.url ?? '')) {
      desatualizado.value = true
    }
  }

  function limpar() {
    dados.value = null
    erro.value = ''
    desatualizado.value = true
    ultimaBusca = 0
  }

  return {
    dados,
    dias,
    erro,
    total,
    itens,
    prazos: PRAZOS,
    atualizar,
    definirPrazo,
    observarGravacao,
    limpar,
  }
})
