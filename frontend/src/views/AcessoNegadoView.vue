<script setup>
import { RouterLink } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Acesso negado</h1>
      <p class="texto-secundario">
        Seu nível de acesso ({{ auth.nivelRotulo }}) não permite abrir esta página. Se precisar dela, fale com o
        administrador da empresa.
      </p>
    </header>
    <div>
      <RouterLink class="botao botao--primario" :to="{ name: auth.telaInicial }">
        Voltar ao início
      </RouterLink>
    </div>
  </section>
</template>
