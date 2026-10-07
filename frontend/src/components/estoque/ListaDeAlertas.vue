<script setup>
import { computed } from 'vue'

import { formatarQuantidade } from '@/composables/useFormatacao'

const props = defineProps({
  itens: { type: Array, required: true },
  limite: { type: Number, default: 0 },
})

const visiveis = computed(() => (props.limite ? props.itens.slice(0, props.limite) : props.itens))

const etiquetas = {
  repor: 'repor',
  usar: 'usar logo',
  expedir: 'expedir logo',
  descartar: 'descartar',
}

function prazo(dias) {
  if (dias < 0) {
    const passados = Math.abs(dias)
    return `vencido há ${passados} ${passados === 1 ? 'dia' : 'dias'}`
  }
  if (dias === 0) return 'vence hoje'
  return `vence em ${dias} ${dias === 1 ? 'dia' : 'dias'}`
}
</script>

<template>
  <ul class="alertas">
    <li v-for="item in visiveis" :key="item.chave" class="alertas__item">
      <span class="alertas__tipo" :class="`alertas__tipo--${item.tipo}`">{{ etiquetas[item.tipo] }}</span>
      <span class="alertas__texto">
        <template v-if="item.tipo === 'repor'">
          <strong>{{ item.dado.nome }}</strong> está com
          {{ formatarQuantidade(item.dado.saldo, item.dado.unidade_medida) }}, abaixo do mínimo de
          {{ formatarQuantidade(item.dado.estoque_minimo, item.dado.unidade_medida) }}.
        </template>
        <template v-else-if="item.origem === 'materia_prima'">
          Lote <strong class="numero">{{ item.dado.numero_lote }}</strong> de
          {{ item.dado.materia_prima.nome }},
          {{ formatarQuantidade(item.dado.saldo, item.dado.materia_prima.unidade_medida) }} em estoque,
          <strong>{{ prazo(item.dias) }}</strong>.
        </template>
        <template v-else>
          Lote
          <RouterLink class="numero" :to="{ name: 'lotes.detalhe', params: { id: item.dado.lote_id } }">{{ item.dado.codigo_lote }}</RouterLink>
          de {{ item.dado.produto.nome }},
          {{ formatarQuantidade(item.dado.saldo, item.dado.unidade_medida) }} na agroindústria,
          <strong>{{ prazo(item.dias) }}</strong>.
        </template>
      </span>
    </li>
  </ul>
</template>

<style scoped>
.alertas {
  display: flex;
  flex-direction: column;
  gap: 0.55rem;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: var(--tipo-compacto);
}

.alertas__item {
  display: flex;
  align-items: baseline;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.alertas__texto {
  flex: 1 1 14rem;
}

.alertas__tipo {
  min-width: 6.5rem;
  padding: 0.05rem 0.5rem;
  border: 1px solid transparent;
  border-radius: 999px;
  font-size: var(--tipo-mini);
  font-weight: 700;
  text-align: center;
  white-space: nowrap;
}

.alertas__tipo--descartar {
  background: var(--vermelho-100);
  border-color: #fda29b;
  color: #7a271a;
}

.alertas__tipo--repor {
  background: var(--azul-100);
  border-color: #b2ccff;
  color: #194185;
}

.alertas__tipo--usar,
.alertas__tipo--expedir {
  background: var(--branco);
  border-color: #f5c98a;
  color: #7a3c06;
}
</style>
