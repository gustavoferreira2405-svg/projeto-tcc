<script setup>
defineProps({
  codigo: { type: String, required: true },
  loteId: { type: [Number, String], default: null },
  origem: { type: Boolean, default: false },
  grande: { type: Boolean, default: false },
})
</script>

<template>
  <RouterLink
    v-if="loteId"
    class="etiqueta-lote etiqueta-lote--link"
    :class="{ 'etiqueta-lote--origem': origem, 'etiqueta-lote--grande': grande }"
    :to="{ name: 'lotes.detalhe', params: { id: loteId } }"
  >
    {{ codigo }}
  </RouterLink>
  <span
    v-else
    class="etiqueta-lote"
    :class="{ 'etiqueta-lote--origem': origem, 'etiqueta-lote--grande': grande }"
  >
    {{ codigo }}
  </span>
</template>

<style scoped>
.etiqueta-lote {
  display: inline-flex;
  align-items: center;
  gap: 0.4em;
  padding: 0.14em 0.55em 0.14em 0.42em;
  border: 1.5px solid var(--cinza-900);
  border-radius: 3px;
  background: var(--branco);
  color: var(--cinza-900);
  font-family: var(--fonte);
  font-stretch: 88%;
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.01em;
  line-height: 1.3;
  white-space: nowrap;
  text-decoration: none;
  vertical-align: baseline;
}

.etiqueta-lote::before {
  content: '';
  flex: none;
  width: 0.42em;
  height: 0.42em;
  border: 1.5px solid currentColor;
  border-radius: 50%;
}

.etiqueta-lote--origem {
  border-width: 1px;
  border-color: var(--cinza-500);
  color: var(--cinza-700);
  font-weight: 600;
}

.etiqueta-lote--grande {
  padding: 0.12em 0.5em 0.12em 0.4em;
  border-width: 2px;
  font-size: var(--tipo-grande);
}

.etiqueta-lote--link:hover {
  border-color: var(--verde-700);
  background: var(--verde-100);
  color: var(--verde-900);
}

@media (max-width: 720px) {
  .etiqueta-lote--link {
    position: relative;
  }

  .etiqueta-lote--link::after {
    content: '';
    position: absolute;
    inset: -10px -4px;
  }
}
</style>
