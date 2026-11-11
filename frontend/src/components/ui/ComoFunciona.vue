<script setup>
import { ref, useId } from 'vue'

defineProps({
  rotulo: { type: String, default: 'Como funciona' },
  topico: { type: String, default: '' },
})

const id = useId()
const aberto = ref(false)
</script>

<template>
  <div class="como-funciona">
    <button
      class="como-funciona__botao"
      type="button"
      :aria-expanded="aberto"
      :aria-controls="id"
      @click="aberto = !aberto"
    >
      <svg class="como-funciona__seta" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
        <path d="M6 3.5 10.5 8 6 12.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
      {{ rotulo }}
    </button>
    <div v-show="aberto" :id="id" class="como-funciona__texto">
      <slot />
      <RouterLink v-if="topico" class="como-funciona__ajuda" :to="{ name: 'ajuda', params: { topico } }">
        Ver o passo a passo na central de ajuda
      </RouterLink>
    </div>
  </div>
</template>

<style scoped>
.como-funciona {
  display: grid;
  justify-items: start;
  gap: var(--espaco-2);
  margin-top: var(--espaco-1);
}

.como-funciona__botao {
  display: inline-flex;
  align-items: center;
  gap: var(--espaco-1);
  min-height: 32px;
  margin-left: calc(var(--espaco-2) * -1);
  padding: 0 var(--espaco-2);
  background: transparent;
  border: none;
  border-radius: var(--raio-sm);
  font-size: var(--tipo-rotulo);
  font-weight: 600;
  color: var(--verde-700);
  cursor: pointer;
}

.como-funciona__botao:hover {
  background: var(--verde-100);
  text-decoration: underline;
}

.como-funciona__seta {
  flex: none;
  transition: transform 0.15s ease-out;
}

.como-funciona__botao[aria-expanded='true'] .como-funciona__seta {
  transform: rotate(90deg);
}

.como-funciona__texto {
  display: grid;
  gap: var(--espaco-2);
  max-width: 68ch;
  padding: var(--espaco-3) var(--espaco-4);
  background: var(--branco);
  border: 1px solid var(--borda);
  border-radius: var(--raio-sm);
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
}

.como-funciona__ajuda {
  justify-self: start;
  font-weight: 600;
}

@media (max-width: 720px) {
  .como-funciona__botao {
    min-height: var(--alvo);
  }

  .como-funciona__ajuda {
    display: inline-flex;
    align-items: center;
    min-height: var(--alvo);
  }
}

@media (prefers-reduced-motion: reduce) {
  .como-funciona__seta {
    transition: none;
  }
}
</style>
