<script setup>
import { computed } from 'vue'
import { Line } from 'vue-chartjs'

import { cores, grade, textoEixo } from './chartjs'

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
      // Não liga pontos através de períodos sem dado: uma linha reta ali
      // sugeriria produção que não houve.
      spanGaps: false,
    },
  ],
}))

const opcoes = computed(() => ({
  responsive: true,
  maintainAspectRatio: false,
  // Sem animacao: o desenho passa a ser sincrono, entao o grafico ja aparece
  // pronto mesmo se a aba estiver em segundo plano na primeira carga — e
  // poupa quadros no celular simples usado no chao de fabrica.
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
</script>

<template>
  <div class="grafico">
    <Line :data="dadosDoGrafico" :options="opcoes" />
  </div>
</template>

<style scoped>
.grafico {
  position: relative;
  height: 300px;
}
</style>
