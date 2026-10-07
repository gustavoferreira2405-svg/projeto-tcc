<script setup>
defineProps({
  ativo: { type: Boolean, required: true },
})
</script>

<template>
  <span class="distintivo" :class="ativo ? 'distintivo--ativo' : 'distintivo--inativo'">
    {{ ativo ? 'Ativo' : 'Inativo' }}
  </span>
</template>

<style scoped>
.distintivo {
  display: inline-block;
  padding: 0.15rem 0.6rem;
  border-radius: 3px;
  font-size: var(--tipo-meta);
  font-weight: 600;
  border: 1px solid transparent;
}

.distintivo--ativo {
  background: var(--verde-100);
  color: var(--verde-900);
  border-color: var(--verde-300);
}

.distintivo--inativo {
  background: var(--cinza-100);
  color: var(--cinza-700);
  border-color: var(--cinza-300);
}
</style>
