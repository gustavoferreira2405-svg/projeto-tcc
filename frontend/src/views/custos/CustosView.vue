<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Custo por lote: matéria-prima, mão de obra e custos indiretos',
  'Custo unitário por unidade produzida',
  'Comparativo de custos por período e por produto',
]
</script>

<template>
  <PainelEtapa
    titulo="Gestão de custos"
    descricao="Custo total e custo unitário derivados dos dados do lote."
    etapa="Etapa 5"
    :itens="itens"
  />
</template>
