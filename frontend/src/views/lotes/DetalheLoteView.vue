<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Dados do lote e identificação de quem o registrou',
  'Matérias-primas consumidas e suas origens',
  'Custo total e custo unitário calculados',
  'Rendimento e desperdício do lote',
]
</script>

<template>
  <PainelEtapa
    titulo="Detalhe do lote"
    descricao="Histórico produtivo consolidado de um lote específico."
    etapa="Etapa 3"
    :itens="itens"
  />
</template>
