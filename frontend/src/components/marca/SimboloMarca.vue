<script setup>
defineProps({
  tamanho: { type: Number, default: 48 },
  claro: { type: Boolean, default: true },
})
</script>

<template>
  <svg
    class="simbolo"
    :class="{ 'simbolo--escuro': !claro }"
    :width="tamanho"
    :height="tamanho"
    viewBox="0 0 48 48"
    aria-hidden="true"
  >
    <rect class="simbolo__fundo" x="2" y="2" width="44" height="44" rx="12" />
    <path class="simbolo__haste" d="M24 16 L24 34" stroke-width="2" />
    <rect class="simbolo__cheio" x="11" y="13" width="26" height="5" rx="2.5" />
    <rect class="simbolo__meio" x="16" y="22" width="16" height="4" rx="2" />
    <circle class="simbolo__cheio" cx="24" cy="34" r="4.5" />
  </svg>
</template>

<style scoped>
.simbolo {
  flex-shrink: 0;
}

.simbolo__fundo {
  fill: rgba(255, 255, 255, 0.12);
}

.simbolo__haste {
  stroke: rgba(255, 255, 255, 0.5);
}

.simbolo__cheio {
  fill: #ffffff;
}

.simbolo__meio {
  fill: rgba(255, 255, 255, 0.6);
}

.simbolo--escuro .simbolo__fundo {
  fill: var(--verde-700);
}
</style>
