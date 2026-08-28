<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Cadastro com nome, unidade de medida e descrição',
  'Ativação e inativação sem perder o histórico de lotes',
]
</script>

<template>
  <PainelEtapa
    titulo="Produtos"
    descricao="Produtos fabricados pela agroindústria."
    etapa="Etapa 2"
    :itens="itens"
  />
</template>
