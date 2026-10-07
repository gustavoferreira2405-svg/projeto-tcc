<script setup>
defineProps({
  para: { type: [String, Object], required: true },
})
</script>

<template>
  <RouterLink class="link-voltar" :to="para">
    <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
      <path d="M10 3.5 5.5 8 10 12.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
    <slot />
  </RouterLink>
</template>

<style scoped>
.link-voltar {
  display: inline-flex;
  align-items: center;
  align-self: flex-start;
  gap: var(--espaco-1);
  min-height: 32px;
  margin-left: calc(var(--espaco-2) * -1);
  padding: 0 var(--espaco-2);
  border-radius: var(--raio-sm);
  font-size: var(--tipo-compacto);
  font-weight: 600;
  text-decoration: none;
}

.link-voltar:hover {
  background: var(--verde-100);
  text-decoration: underline;
}

.link-voltar svg {
  flex: none;
}

@media (max-width: 720px) {
  .link-voltar {
    min-height: var(--alvo);
  }
}
</style>
