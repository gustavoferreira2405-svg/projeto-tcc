<script setup>
import { RouterLink } from 'vue-router'
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Página não encontrada</h1>
      <p class="texto-secundario">O endereço acessado não existe no sistema.</p>
    </header>
    <div>
      <RouterLink class="botao botao--primario" :to="{ name: 'painel' }">
        Voltar ao painel
      </RouterLink>
    </div>
  </section>
</template>
