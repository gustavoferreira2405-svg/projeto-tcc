<script setup>
defineProps({
  nome: { type: String, required: true },
})
</script>

<template>
  <svg class="icone" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
    <g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
      <template v-if="nome === 'painel'">
        <rect x="3" y="3" width="6" height="6" rx="1.2" />
        <rect x="11" y="3" width="6" height="6" rx="1.2" />
        <rect x="3" y="11" width="6" height="6" rx="1.2" />
        <rect x="11" y="11" width="6" height="6" rx="1.2" />
      </template>
      <template v-else-if="nome === 'recebimentos'">
        <path d="M10 2.5v8" />
        <path d="M6.5 7 10 10.5 13.5 7" />
        <path d="M3 11.5v4.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-4.5" />
      </template>
      <template v-else-if="nome === 'lotes'">
        <path d="M10 2.5 2.5 6.5 10 10.5l7.5-4z" />
        <path d="m2.5 10.25 7.5 4 7.5-4" />
        <path d="m2.5 14 7.5 4 7.5-4" />
      </template>
      <template v-else-if="nome === 'expedicoes'">
        <path d="M2.5 5h9.5v8.5H2.5z" />
        <path d="M12 8h3.2l2.3 2.6v2.9H12" />
        <circle cx="5.5" cy="15" r="1.6" />
        <circle cx="14.5" cy="15" r="1.6" />
      </template>
      <template v-else-if="nome === 'estoque'">
        <path d="M3 2.5v15M17 2.5v15" />
        <path d="M3 6.5h14M3 11.5h14M3 16.5h14" />
      </template>
      <template v-else-if="nome === 'rastreabilidade'">
        <circle cx="4.5" cy="4.5" r="2" />
        <circle cx="15.5" cy="15.5" r="2" />
        <path d="M6.5 4.5h5.5a3 3 0 0 1 0 6H8a3 3 0 0 0 0 6h5.5" />
      </template>
      <template v-else-if="nome === 'custos'">
        <ellipse cx="10" cy="5" rx="6" ry="2.5" />
        <path d="M4 5v5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5V5" />
        <path d="M4 10v5c0 1.4 2.7 2.5 6 2.5s6-1.1 6-2.5v-5" />
      </template>
    </g>
  </svg>
</template>

<style scoped>
.icone {
  flex-shrink: 0;
}
</style>
