<script setup>
import { ref, useId } from 'vue'

defineProps({
  ativos: { type: Number, default: 0 },
  podeLimpar: { type: Boolean, default: false },
})

const emit = defineEmits(['limpar'])

const id = useId()
const aberto = ref(false)
</script>

<template>
  <div class="filtros-barra" :class="{ 'filtros-barra--aberta': aberto }">
    <div class="filtros-barra__principal" :class="{ 'filtros-barra__principal--vazia': !$slots.principal }">
      <slot name="principal" />
      <button
        v-if="$slots.default"
        class="botao botao--secundario filtros-barra__alternar"
        type="button"
        :aria-expanded="aberto"
        :aria-controls="id"
        @click="aberto = !aberto"
      >
        <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true">
          <path d="M3 5.5h14M5.5 10h9M8 14.5h4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
        </svg>
        Filtrar
        <span v-if="ativos" class="filtros-barra__contagem" aria-hidden="true">{{ ativos }}</span>
        <span v-if="ativos" class="apenas-leitor">, {{ ativos }} {{ ativos === 1 ? 'filtro ligado' : 'filtros ligados' }}</span>
      </button>
    </div>
    <div v-if="$slots.default" :id="id" class="filtros-barra__extras">
      <slot />
    </div>
    <div v-if="podeLimpar || $slots.acoes" class="filtros-barra__acoes">
      <button v-if="podeLimpar" class="botao botao--secundario" type="button" @click="emit('limpar')">
        Limpar filtros
      </button>
      <slot name="acoes" />
    </div>
  </div>
</template>

<style scoped>
.filtros-barra {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: var(--espaco-3);
}

.filtros-barra__principal {
  flex: 1.4 1 240px;
  min-width: 0;
}

.filtros-barra__extras {
  display: flex;
  flex: 3 1 420px;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: var(--espaco-3);
  min-width: 0;
}

.filtros-barra__extras > :deep(*) {
  flex: 1 1 150px;
  min-width: 0;
}

.filtros-barra__acoes {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-2);
}

.filtros-barra__alternar {
  display: none;
}

.filtros-barra__principal--vazia {
  display: none;
}

.filtros-barra__contagem {
  display: inline-grid;
  place-items: center;
  min-width: 22px;
  height: 22px;
  padding: 0 6px;
  border-radius: 11px;
  background: var(--verde-700);
  color: var(--branco);
  font-size: var(--tipo-mini);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

@media (max-width: 720px) {
  .filtros-barra {
    display: grid;
    gap: var(--espaco-3);
  }

  .filtros-barra__principal,
  .filtros-barra__principal--vazia {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: end;
    gap: var(--espaco-2);
  }

  .filtros-barra__principal:has(> :only-child) {
    grid-template-columns: minmax(0, 1fr);
  }

  .filtros-barra__alternar {
    display: inline-flex;
  }

  .filtros-barra__extras {
    display: none;
    flex-direction: column;
    align-items: stretch;
    padding: var(--espaco-3) 0 var(--espaco-1);
    border-top: 1px solid var(--borda);
  }

  .filtros-barra--aberta .filtros-barra__extras {
    display: flex;
  }

  .filtros-barra__extras > :deep(*) {
    flex: none;
  }

  .filtros-barra__acoes > * {
    flex: 1 1 auto;
  }
}
</style>
