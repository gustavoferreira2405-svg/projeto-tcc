<script setup>
import { computed } from 'vue'

import { trechosDoTexto } from '@/ajuda/texto'
import { trechosDestacados } from '@/composables/useBusca'

const props = defineProps({
  texto: { type: String, required: true },
  termo: { type: String, default: '' },
})

const partes = computed(() =>
  trechosDoTexto(props.texto).flatMap((trecho) =>
    trechosDestacados(trecho.texto, props.termo).map((parte) => ({ ...parte, negrito: trecho.negrito })),
  ),
)
</script>

<template>
  <template v-for="(parte, indice) in partes" :key="indice">
    <strong v-if="parte.negrito && parte.destaque"><mark>{{ parte.texto }}</mark></strong>
    <strong v-else-if="parte.negrito">{{ parte.texto }}</strong>
    <mark v-else-if="parte.destaque">{{ parte.texto }}</mark>
    <template v-else>{{ parte.texto }}</template>
  </template>
</template>
