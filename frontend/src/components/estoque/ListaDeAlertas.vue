<script setup>
import { computed } from 'vue'

import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import { formatarPrazo, formatarQuantidade } from '@/composables/useFormatacao'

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
          Lote <EtiquetaLote :codigo="item.dado.numero_lote" origem /> de
          {{ item.dado.materia_prima.nome }},
          {{ formatarQuantidade(item.dado.saldo, item.dado.materia_prima.unidade_medida) }} em estoque,
          <strong>{{ formatarPrazo(item.dias) }}</strong>.
        </template>
        <template v-else>
          Lote
          <EtiquetaLote :codigo="item.dado.codigo_lote" :lote-id="item.dado.lote_id" />
          de {{ item.dado.produto.nome }},
          {{ formatarQuantidade(item.dado.saldo, item.dado.unidade_medida) }} na agroindústria,
          <strong>{{ formatarPrazo(item.dias) }}</strong>.
        </template>
      </span>
    </li>
  </ul>
</template>

<style scoped>
.alertas {
  display: flex;
  flex-direction: column;
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: var(--tipo-compacto);
}

.alertas__item {
  display: grid;
  grid-template-columns: 8rem minmax(0, 1fr);
  align-items: baseline;
  gap: var(--espaco-3);
  padding: var(--espaco-2) 0;
  border-bottom: 1px solid var(--cinza-100);
}

.alertas__item:last-child {
  border-bottom: none;
}

.alertas__texto {
  line-height: 1.7;
}

.alertas__tipo {
  display: inline-flex;
  align-items: center;
  justify-self: start;
  gap: 0.3rem;
  padding: 0.05rem 0.5rem 0.05rem 0.4rem;
  border: 1px solid transparent;
  border-radius: 3px;
  font-size: var(--tipo-mini);
  font-weight: 700;
  white-space: nowrap;
}

.alertas__tipo::before {
  content: '';
  flex: none;
  width: 12px;
  height: 12px;
  background: currentColor;
  -webkit-mask: var(--icone-alerta) center / contain no-repeat;
  mask: var(--icone-alerta) center / contain no-repeat;
}

.alertas__tipo--descartar {
  background: var(--vermelho-100);
  border-color: var(--erro-borda);
  color: var(--erro-texto);
}

.alertas__tipo--descartar::before {
  -webkit-mask-image: var(--icone-x);
  mask-image: var(--icone-x);
}

.alertas__tipo--repor {
  background: var(--azul-100);
  border-color: var(--info-borda);
  color: var(--info-texto);
}

.alertas__tipo--usar,
.alertas__tipo--expedir {
  background: var(--laranja-100);
  border-color: var(--atencao-borda);
  color: var(--atencao-texto);
}

@media (max-width: 720px) {
  .alertas__item {
    grid-template-columns: minmax(0, 1fr);
    gap: var(--espaco-1);
    padding: var(--espaco-3) 0;
  }
}
</style>
