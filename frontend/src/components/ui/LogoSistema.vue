<script setup>
/*
  Marca do sistema. Fica isolada num componente para que trocar o desenho
  (ou substituir por um arquivo de imagem) mexa em um lugar só.
*/
defineProps({
  tamanho: { type: Number, default: 36 },
})
</script>

<template>
  <svg
    class="logo"
    :width="tamanho"
    :height="tamanho"
    viewBox="0 0 48 48"
    role="img"
    aria-label="Marca do sistema"
    focusable="false"
  >
    <rect width="48" height="48" rx="12" fill="currentColor" />

    <!-- Folha: a origem agrícola da matéria-prima -->
    <path
      d="M24 11c-7.2 0-13 4.9-13 11.4 0 3.6 1.8 6.7 4.6 8.7C17.9 24.6 21.6 20.6 27 18.6c-4.3 2.9-7.3 7.1-8.6 12.6 1.7.7 3.6 1.1 5.6 1.1 7.2 0 13-4.9 13-11.4S31.2 11 24 11z"
      fill="#fff"
      opacity="0.95"
    />

    <!-- Elos: o lote que se torna rastreável -->
    <circle cx="15" cy="38" r="2.6" fill="#fff" opacity="0.55" />
    <circle cx="24" cy="38" r="2.6" fill="#fff" opacity="0.75" />
    <circle cx="33" cy="38" r="2.6" fill="#fff" opacity="0.55" />
    <path d="M17.6 38h3.8M26.6 38h3.8" stroke="#fff" stroke-width="1.4" opacity="0.6" />
  </svg>
</template>

<style scoped>
.logo {
  display: block;
  flex-shrink: 0;
}
</style>
