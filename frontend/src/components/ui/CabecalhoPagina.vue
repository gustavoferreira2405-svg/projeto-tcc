<script setup>
import ComoFunciona from '@/components/ui/ComoFunciona.vue'

defineProps({
  titulo: { type: String, required: true },
  descricao: { type: String, default: '' },
  topico: { type: String, default: '' },
})
</script>

<template>
  <header class="cabecalho-pagina">
    <div class="cabecalho-pagina__texto">
      <h1>{{ titulo }}</h1>
      <p v-if="descricao" class="texto-secundario">{{ descricao }}</p>
      <ComoFunciona v-if="$slots.ajuda" :topico="topico">
        <slot name="ajuda" />
      </ComoFunciona>
    </div>
    <div v-if="$slots.acoes" class="cabecalho-pagina__acoes">
      <slot name="acoes" />
    </div>
  </header>
</template>

<style scoped>
.cabecalho-pagina {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  justify-content: space-between;
  gap: var(--espaco-4);
}

.cabecalho-pagina__texto {
  display: flex;
  flex-direction: column;
  min-width: 0;
  max-width: 68ch;
}

.cabecalho-pagina__acoes {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-2);
}

.cabecalho-pagina__acoes :slotted(.botao) {
  text-decoration: none;
}

@media (max-width: 768px) {
  .cabecalho-pagina__acoes {
    width: 100%;
  }

  .cabecalho-pagina__acoes :slotted(.botao) {
    flex: 1 1 100%;
  }
}
</style>
