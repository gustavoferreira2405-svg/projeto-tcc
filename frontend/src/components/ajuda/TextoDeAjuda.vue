<script setup>
import { computed } from 'vue'

import { trechosDoTexto } from '@/ajuda/texto'

const props = defineProps({
  texto: { type: String, required: true },
})

const trechos = computed(() => trechosDoTexto(props.texto))
</script>

<template>
  <template v-for="(trecho, indice) in trechos" :key="indice">
    <strong v-if="trecho.negrito">{{ trecho.texto }}</strong>
    <template v-else>{{ trecho.texto }}</template>
  </template>
</template>
