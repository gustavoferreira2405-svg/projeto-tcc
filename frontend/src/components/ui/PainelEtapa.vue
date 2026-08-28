<script setup>
defineProps({
  titulo: { type: String, required: true },
  descricao: { type: String, required: true },
  etapa: { type: String, required: true },
  itens: { type: Array, default: () => [] },
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>{{ titulo }}</h1>
      <p class="texto-secundario">{{ descricao }}</p>
    </header>

    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <p class="alerta alerta--info">
          Este módulo entra na <strong>{{ etapa }}</strong> da construção.
        </p>
        <template v-if="itens.length">
          <h2>O que será entregue aqui</h2>
          <ul class="lista">
            <li v-for="item in itens" :key="item">{{ item }}</li>
          </ul>
        </template>
      </div>
    </div>
  </section>
</template>

<style scoped>
.lista {
  margin: 0;
  padding-left: 1.25rem;
  color: var(--cinza-700);
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}
</style>
