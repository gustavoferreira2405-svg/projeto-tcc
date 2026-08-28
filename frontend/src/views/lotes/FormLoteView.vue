<script setup>
import PainelEtapa from '@/components/ui/PainelEtapa.vue'

const itens = [
  'Dados do lote: produto, quantidade produzida, datas de fabricação e validade',
  'Matérias-primas consumidas, com lote de origem, procedência e fornecedor',
  'Custos de mão de obra e custos indiretos do lote',
  'Geração automática do código único do lote',
]
</script>

<template>
  <PainelEtapa
    titulo="Registrar lote de produção"
    descricao="A entrada única de dados do sistema. Tudo o mais é derivado deste registro."
    etapa="Etapa 3"
    :itens="itens"
  />
</template>
