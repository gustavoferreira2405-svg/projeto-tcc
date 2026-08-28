<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Listagem paginada com filtros por período, produto e código do lote',
  'Acesso ao detalhe completo de cada lote',
  'Botão de registro de novo lote',
]
</script>

<template>
  <PainelEtapa
    titulo="Lotes de produção"
    descricao="Histórico dos lotes registrados, com busca por código, produto e período."
    etapa="Etapa 3"
    :itens="itens"
  />
</template>
