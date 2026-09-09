<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

import AppLayout from '@/layouts/AppLayout.vue'

const route = useRoute()

const usaMoldura = computed(() => route.meta.layout !== 'auth')
</script>
<template>
  <AppLayout v-if="usaMoldura" />
  <RouterView v-else />
</template>
