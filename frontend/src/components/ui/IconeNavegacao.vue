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
      <template v-else-if="nome === 'produtos'">
        <path d="M10 2.5 17 6v8l-7 3.5L3 14V6z" />
        <path d="m3 6 7 3.5L17 6" />
        <path d="M10 9.5v8" />
      </template>
      <template v-else-if="nome === 'materias-primas'">
        <path d="M4 16.5c0-7.2 4.4-11.7 12.5-12.2-.3 8-4.9 12.4-12.5 12.2Z" />
        <path d="m4 16.5 7-7" />
      </template>
      <template v-else-if="nome === 'fornecedores'">
        <path d="M3 17.5V6l7-3.5L17 6v11.5" />
        <path d="M7.5 17.5v-5h5v5" />
        <path d="M2 17.5h16" />
      </template>
      <template v-else-if="nome === 'clientes'">
        <path d="M3.5 9.5v8h13v-8" />
        <path d="M2.5 9.5h15L16 3.5H4z" />
        <path d="M8 17.5v-4h4v4" />
      </template>
      <template v-else-if="nome === 'inicio'">
        <path d="M3 9.2 10 3.5l7 5.7" />
        <path d="M5 8v8.5h10V8" />
        <path d="M8.5 16.5v-4.5h3v4.5" />
      </template>
      <template v-else-if="nome === 'usuarios'">
        <circle cx="7.5" cy="7" r="2.8" />
        <path d="M2.5 16.5c.6-2.8 2.6-4.3 5-4.3s4.4 1.5 5 4.3" />
        <path d="M13 4.6a2.6 2.6 0 0 1 0 5" />
        <path d="M14.5 12.4c1.5.5 2.6 1.9 3 4.1" />
      </template>
      <template v-else-if="nome === 'auditoria'">
        <rect x="4" y="3" width="12" height="14.5" rx="1.5" />
        <path d="M7.5 7.5h5M7.5 10.5h5M7.5 13.5h3" />
      </template>
      <template v-else-if="nome === 'empresa'">
        <path d="M3.5 17.5v-11l6.5-3 6.5 3v11" />
        <path d="M2.5 17.5h15" />
        <path d="M7.5 9.5h1.5M11 9.5h1.5M7.5 13h1.5M11 13h1.5" />
      </template>
      <template v-else-if="nome === 'lancar'">
        <path d="M10 4v12M4 10h12" stroke-width="2.2" />
      </template>
      <template v-else-if="nome === 'mais'">
        <circle cx="4.5" cy="10" r="1.4" fill="currentColor" />
        <circle cx="10" cy="10" r="1.4" fill="currentColor" />
        <circle cx="15.5" cy="10" r="1.4" fill="currentColor" />
      </template>
      <template v-else-if="nome === 'seta-baixo'">
        <path d="m6 8 4 4 4-4" />
      </template>
    </g>
  </svg>
</template>

<style scoped>
.icone {
  flex-shrink: 0;
}
</style>
