<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Cadastro com nome, documento e contato',
  'Vínculo com os lotes de matéria-prima recebidos',
]
</script>

<template>
  <PainelEtapa
    titulo="Fornecedores"
    descricao="Origem das matérias-primas, base da rastreabilidade."
    etapa="Etapa 2"
    :itens="itens"
  />
</template>
