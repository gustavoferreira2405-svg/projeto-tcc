<script setup>
import { RouterLink } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Página não encontrada</h1>
      <p class="texto-secundario">O endereço acessado não existe no sistema.</p>
    </header>
    <div>
      <RouterLink class="botao botao--primario" :to="{ name: auth.telaInicial }">
        Voltar ao início
      </RouterLink>
    </div>
  </section>
</template>
