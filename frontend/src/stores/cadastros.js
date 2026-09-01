import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import { fornecedoresApi, materiasPrimasApi, produtosApi } from '@/api/cadastros'
import { recebimentosApi } from '@/api/estoque'

/**
 * Listas de apoio ao formulário do lote.
 *
 * Traz só os cadastros ativos: um produto inativado não pode receber lote novo
 * (o back-end recusa), então nem deve aparecer como opção. Registros inativos
 * continuam visíveis nos lotes antigos — inativar não reescreve o histórico.
 */
export const useCadastrosStore = defineStore('cadastros', () => {
  const produtos = ref([])
  const materiasPrimas = ref([])
  const fornecedores = ref([])
  const recebimentos = ref([])
  const carregado = ref(false)
  const carregando = ref(false)

  let promessaEmAndamento = null

  const produtosParaSelecao = computed(() =>
    produtos.value.map((p) => ({ valor: p.id, rotulo: p.nome })),
  )

  const materiasPrimasParaSelecao = computed(() =>
    materiasPrimas.value.map((mp) => ({ valor: mp.id, rotulo: `${mp.nome} (${mp.unidade_medida})` })),
  )

  const fornecedoresParaSelecao = computed(() =>
    fornecedores.value.map((f) => ({ valor: f.id, rotulo: f.nome })),
  )

  /**
   * Entregas que ainda tem saldo, para o formulario do lote.
   *
   * O operador escolhe a ENTREGA, nao a materia-prima solta: origem,
   * fornecedor e preco vem junto, e o sistema sabe quanto ainda ha.
   */
  const recebimentosParaSelecao = computed(() =>
    recebimentos.value.map((r) => ({
      valor: r.id,
      rotulo: `${r.materia_prima?.nome} · lote ${r.numero_lote}${
        r.saldo !== null ? ` · saldo ${Number(r.saldo).toLocaleString('pt-BR')} ${r.materia_prima?.unidade_medida}` : ''
      }`,
    })),
  )

  function recebimentoPorId(id) {
    return recebimentos.value.find((r) => r.id === Number(id)) ?? null
  }

  function produtoPorId(id) {
    return produtos.value.find((p) => p.id === Number(id)) ?? null
  }

  function materiaPrimaPorId(id) {
    return materiasPrimas.value.find((mp) => mp.id === Number(id)) ?? null
  }

  function fornecedorPorId(id) {
    return fornecedores.value.find((f) => f.id === Number(id)) ?? null
  }

  async function carregar(forcar = false) {
    if (carregado.value && !forcar) return
    if (promessaEmAndamento) return promessaEmAndamento

    carregando.value = true
    const paginaCheia = { por_pagina: 100, ativo: 1 }

    promessaEmAndamento = Promise.all([
      produtosApi.listar(paginaCheia),
      materiasPrimasApi.listar(paginaCheia),
      fornecedoresApi.listar({ por_pagina: 100 }),
      // Só entregas com saldo: oferecer uma entrega esgotada levaria o
      // operador a um erro de validação que ele não teria como prever.
      recebimentosApi.listar({ por_pagina: 100, com_saldo: 1 }),
    ])
      .then(([resProdutos, resMaterias, resFornecedores, resRecebimentos]) => {
        produtos.value = resProdutos.data
        materiasPrimas.value = resMaterias.data
        fornecedores.value = resFornecedores.data
        recebimentos.value = resRecebimentos.data
        carregado.value = true
      })
      .finally(() => {
        carregando.value = false
        promessaEmAndamento = null
      })

    return promessaEmAndamento
  }

  return {
    produtos,
    materiasPrimas,
    fornecedores,
    recebimentos,
    carregado,
    carregando,
    produtosParaSelecao,
    materiasPrimasParaSelecao,
    fornecedoresParaSelecao,
    recebimentosParaSelecao,
    recebimentoPorId,
    produtoPorId,
    materiaPrimaPorId,
    fornecedorPorId,
    carregar,
  }
})
