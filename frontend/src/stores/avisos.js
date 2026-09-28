import { defineStore } from 'pinia'
import { ref } from 'vue'

const DURACAO = { sucesso: 4500, info: 6000, erro: 9000 }

export const useAvisosStore = defineStore('avisos', () => {
  const avisos = ref([])
  let proximoId = 1

  function remover(id) {
    avisos.value = avisos.value.filter((aviso) => aviso.id !== id)
  }

  function avisar(texto, tipo = 'sucesso') {
    const id = proximoId++
    avisos.value = [...avisos.value.slice(-3), { id, texto, tipo }]
    setTimeout(() => remover(id), DURACAO[tipo] ?? DURACAO.sucesso)
    return id
  }

  return { avisos, avisar, remover }
})
