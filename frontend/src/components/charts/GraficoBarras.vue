<script setup>
import { computed } from 'vue'
import { Bar } from 'vue-chartjs'

import { cores, grade, textoEixo } from './chartjs'
import DadosDoGrafico from './DadosDoGrafico.vue'
import { descreverSerie } from './descricao'

const props = defineProps({
  rotulos: { type: Array, required: true },
  dados: { type: Array, required: true },
  titulo: { type: String, default: '' },
  formatador: { type: Function, default: (v) => v },
  cor: { type: String, default: cores.serie },
  horizontal: { type: Boolean, default: false },
  aviso: { type: String, default: '' },
  linhaFinal: { type: Object, default: null },
  complementos: { type: Array, default: () => [] },
  marcas: { type: Array, default: () => [] },
})

const rotulosDoGrafico = computed(() =>
  props.rotulos.map((rotulo, i) => (props.marcas[i] ? [rotulo, `(${props.marcas[i]})`] : rotulo)),
)

const dadosDoGrafico = computed(() => ({
  labels: rotulosDoGrafico.value,
  datasets: [
    {
      label: props.titulo,
      data: props.dados,
      backgroundColor: props.cor,
      borderRadius: 4,
      maxBarThickness: 46,
    },
  ],
}))

const opcoes = computed(() => ({
  indexAxis: props.horizontal ? 'y' : 'x',
  responsive: true,
  maintainAspectRatio: false,
  animation: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      callbacks: {
        label: (contexto) =>
          `${props.titulo}: ${props.formatador(props.horizontal ? contexto.parsed.x : contexto.parsed.y)}`,
      },
    },
  },
  scales: {
    x: {
      beginAtZero: true,
      grid: { color: grade },
      ticks: {
        color: textoEixo,
        callback: (valor, indice) =>
          props.horizontal ? props.formatador(valor) : rotulosDoGrafico.value[indice],
      },
    },
    y: {
      beginAtZero: true,
      grid: { color: grade },
      ticks: {
        color: textoEixo,
        callback: (valor, indice) =>
          props.horizontal ? rotulosDoGrafico.value[indice] : props.formatador(valor),
      },
    },
  },
}))

const descricao = computed(() =>
  descreverSerie({
    ...props,
    complementos: [...props.complementos, ...(props.linhaFinal ? [props.linhaFinal.frase] : [])],
  }),
)
</script>

<template>
  <div class="grafico" :style="{ height: `${Math.max(300, horizontal ? rotulos.length * 38 + 60 : 300)}px` }">
    <Bar :data="dadosDoGrafico" :options="opcoes" :aria-label="descricao" />
  </div>
  <div v-if="linhaFinal || $slots.default" class="grafico__rodape">
    <p v-if="linhaFinal" class="grafico__linha-final">{{ linhaFinal.frase }}</p>
    <slot />
  </div>
  <DadosDoGrafico
    :titulo="titulo"
    :rotulos="rotulos"
    :dados="dados"
    :formatador="formatador"
    :linha-final="linhaFinal"
    :marcas="marcas"
    rotulo-da-coluna="Item"
  />
</template>

<style scoped>
.grafico {
  position: relative;
}

.grafico__rodape {
  display: grid;
  gap: var(--espaco-2);
}

.grafico__linha-final {
  padding-top: var(--espaco-2);
  border-top: 1px dashed var(--borda-campo);
  font-size: var(--tipo-compacto);
  font-variant-numeric: tabular-nums;
  color: var(--cinza-700);
}
</style>
