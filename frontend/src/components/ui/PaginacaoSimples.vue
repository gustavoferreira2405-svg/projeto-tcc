<script setup>
const pagina = defineModel({ type: Number, required: true })

defineProps({
  ultimaPagina: { type: Number, required: true },
  total: { type: Number, default: 0 },
})
</script>

<template>
  <nav v-if="ultimaPagina > 1" class="paginacao" aria-label="Paginação">
    <button
      class="botao botao--secundario"
      type="button"
      :disabled="pagina <= 1"
      @click="pagina = pagina - 1"
    >
      Anterior
    </button>

    <span class="paginacao__situacao" aria-live="polite">
      Página {{ pagina }} de {{ ultimaPagina }}
      <span class="paginacao__total">({{ total }} registros)</span>
    </span>

    <button
      class="botao botao--secundario"
      type="button"
      :disabled="pagina >= ultimaPagina"
      @click="pagina = pagina + 1"
    >
      Próxima
    </button>
  </nav>
  <p v-else-if="total > 0" class="paginacao__resumo">
    {{ total }} {{ total === 1 ? 'registro' : 'registros' }}
  </p>
</template>

<style scoped>
.paginacao {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
  padding: 0.75rem 0 0;
}

.paginacao__situacao {
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
}

.paginacao__total {
  color: var(--cinza-500);
}

.paginacao__resumo {
  padding-top: 0.75rem;
  font-size: var(--tipo-rotulo);
  color: var(--cinza-500);
}
</style>
