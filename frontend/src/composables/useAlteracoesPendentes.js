import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { onBeforeRouteLeave } from 'vue-router'

const PERGUNTA = 'Há alterações que ainda não foram salvas. Sair mesmo assim e descartá-las?'

export function useAlteracoesPendentes(fonte) {
  const referencia = ref(JSON.stringify(fonte()))
  const pendente = computed(() => JSON.stringify(fonte()) !== referencia.value)

  function marcarComoSalvo() {
    referencia.value = JSON.stringify(fonte())
  }

  onBeforeRouteLeave(() => !pendente.value || window.confirm(PERGUNTA))

  function aoFecharAba(evento) {
    if (!pendente.value) return
    evento.preventDefault()
    evento.returnValue = ''
  }

  onMounted(() => window.addEventListener('beforeunload', aoFecharAba))
  onBeforeUnmount(() => window.removeEventListener('beforeunload', aoFecharAba))

  return { pendente, marcarComoSalvo }
}
