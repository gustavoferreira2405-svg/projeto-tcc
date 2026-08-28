<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Cadastro com nome, unidade de medida e custo de referência',
  'O custo de referência apenas pré-preenche o formulário do lote',
]
</script>

<template>
  <PainelEtapa
    titulo="Matérias-primas"
    descricao="Insumos utilizados na produção."
    etapa="Etapa 2"
    :itens="itens"
  />
</template>
