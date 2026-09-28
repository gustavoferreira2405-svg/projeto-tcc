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
  cor: { type: String, default: cores.verde },
  horizontal: { type: Boolean, default: false },
})

const dadosDoGrafico = computed(() => ({
  labels: props.rotulos,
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
          props.horizontal ? props.formatador(valor) : props.rotulos[indice],
      },
    },
    y: {
      beginAtZero: true,
      grid: { color: grade },
      ticks: {
        color: textoEixo,
        callback: (valor, indice) =>
          props.horizontal ? props.rotulos[indice] : props.formatador(valor),
      },
    },
  },
}))

const descricao = computed(() => descreverSerie(props))
</script>

<template>
  <div class="grafico" :style="{ height: `${Math.max(300, horizontal ? rotulos.length * 38 + 60 : 300)}px` }">
    <Bar :data="dadosDoGrafico" :options="opcoes" :aria-label="descricao" />
  </div>
  <DadosDoGrafico
    :titulo="titulo"
    :rotulos="rotulos"
    :dados="dados"
    :formatador="formatador"
    rotulo-da-coluna="Item"
  />
</template>

<style scoped>
.grafico {
  position: relative;
}
</style>
