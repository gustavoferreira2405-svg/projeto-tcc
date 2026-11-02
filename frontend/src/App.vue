<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

import AvisosGlobais from '@/components/ui/AvisosGlobais.vue'
import AppLayout from '@/layouts/AppLayout.vue'

const route = useRoute()

const usaMoldura = computed(() => route.matched.length > 0 && route.meta.layout !== 'auth')

const anuncio = ref('')

watch(
  () => route.path,
  async (_, anterior) => {
    if (anterior === undefined) return

    await nextTick()
    setTimeout(() => {
      anuncio.value = ''
      requestAnimationFrame(() => {
        anuncio.value = `Página: ${route.meta.titulo ?? document.title}`
      })
      const topicoDaAjuda = route.name === 'ajuda' && route.params.topico
      if (!topicoDaAjuda && !document.querySelector('[aria-modal="true"]')) {
        document.getElementById('conteudo')?.focus({ preventScroll: true })
      }
    }, 120)
  },
)
</script>

<template>
  <AppLayout v-if="usaMoldura" />
  <RouterView v-else />
  <p class="apenas-leitor" aria-live="polite" aria-atomic="true">{{ anuncio }}</p>
  <AvisosGlobais />
</template>
