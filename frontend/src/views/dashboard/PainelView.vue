<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Cartões-síntese: volume produzido, consumo de matéria-prima, rendimento, desperdício, custo total e custo unitário',
  'Gráfico de linha para a evolução no tempo',
  'Gráfico de barras para comparar produtos e lotes',
  'Filtros por período, produto e lote',
  'Nenhum lançamento manual: tudo derivado do registro do lote',
]
</script>

<template>
  <PainelEtapa
    titulo="Painel gerencial"
    descricao="Os 6 indicadores consolidados automaticamente a partir dos lotes registrados."
    etapa="Etapa 6"
    :itens="itens"
  />
</template>
