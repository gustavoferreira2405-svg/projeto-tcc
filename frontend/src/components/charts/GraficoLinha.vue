<script setup>
import { computed } from 'vue'
import { Line } from 'vue-chartjs'

import { cores, grade, textoEixo } from './chartjs'
import DadosDoGrafico from './DadosDoGrafico.vue'
import { descreverSerie } from './descricao'

const props = defineProps({
  rotulos: { type: Array, required: true },
  dados: { type: Array, required: true },
  titulo: { type: String, default: '' },
  formatador: { type: Function, default: (v) => v },
  cor: { type: String, default: cores.verde },
  corPreenchimento: { type: String, default: cores.verdeClaro },
})

const dadosDoGrafico = computed(() => ({
  labels: props.rotulos,
  datasets: [
    {
      label: props.titulo,
      data: props.dados,
      borderColor: props.cor,
      backgroundColor: props.corPreenchimento,
      borderWidth: 2,
      pointRadius: 3,
      pointHoverRadius: 6,
      pointBackgroundColor: props.cor,
      fill: true,
      tension: 0.25,
      spanGaps: false,
    },
  ],
}))

const opcoes = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  animation: false,
  interaction: { mode: 'index', intersect: false },
  plugins: {
    legend: { display: false },
    tooltip: {
      callbacks: {
        label: (contexto) => `${props.titulo}: ${props.formatador(contexto.parsed.y)}`,
      },
    },
  },
  scales: {
    x: {
      grid: { color: grade },
      ticks: { color: textoEixo, maxRotation: 0, autoSkipPadding: 12 },
    },
    y: {
      beginAtZero: true,
      grid: { color: grade },
      ticks: { color: textoEixo, callback: (valor) => props.formatador(valor) },
    },
  },
}))

const descricao = computed(() => descreverSerie(props))
</script>

<template>
  <div class="grafico">
    <Line :data="dadosDoGrafico" :options="opcoes" :aria-label="descricao" />
  </div>
  <DadosDoGrafico
    :titulo="titulo"
    :rotulos="rotulos"
    :dados="dados"
    :formatador="formatador"
    rotulo-da-coluna="Período"
  />
</template>

<style scoped>
.grafico {
  position: relative;
  height: 300px;
}
</style>
