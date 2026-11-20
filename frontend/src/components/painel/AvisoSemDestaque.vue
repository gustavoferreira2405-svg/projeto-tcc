<script setup>
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>
<template>
  <p class="alerta alerta--info" role="status">
    Nenhum produto em destaque. Marque <strong>Destacar no painel</strong> no
    <RouterLink v-if="auth.pode('cadastros.gerenciar')" :to="{ name: 'cadastros.produtos' }">cadastro do produto</RouterLink>
    <template v-else>cadastro do produto</template>.
  </p>
</template>
