<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import AppLayout from '@/layouts/AppLayout.vue'

const route = useRoute()

// A tela de login não usa a moldura de navegação.
const usaMoldura = computed(() => route.meta.layout !== 'auth')
</script>

<template>
  <AppLayout v-if="usaMoldura" />
  <RouterView v-else />
</template>
