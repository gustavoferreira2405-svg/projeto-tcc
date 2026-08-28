<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Montante: do lote de produção até a matéria-prima, o lote de origem e o fornecedor',
  'Jusante: de um lote de matéria-prima até todos os lotes que o consumiram',
  'Busca livre por lote de matéria-prima, procedência e fornecedor (apoio a recall)',
]
</script>

<template>
  <PainelEtapa
    titulo="Rastreabilidade"
    descricao="Reconstitui o percurso do produto a montante e a jusante, ancorado no número do lote."
    etapa="Etapa 4"
    :itens="itens"
  />
</template>
