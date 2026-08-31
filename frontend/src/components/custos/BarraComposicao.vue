<script setup>
import { computed } from 'vue'

import { formatarMoeda, formatarPercentual } from '@/composables/useFormatacao'

const props = defineProps({
  custoMateriaPrima: { type: [String, Number], default: 0 },
  custoPorTipo: { type: Object, default: () => ({}) },
  custoTotal: { type: [String, Number], default: 0 },
})

const total = computed(() => Number(props.custoTotal) || 0)

/**
 * Composição do custo, da maior parcela para a menor. Em polpa de fruta a
 * matéria-prima costuma passar de 85% — é o número que diz onde mexer.
 */
const parcelas = computed(() => {
  const itens = [
    { chave: 'materia_prima', rotulo: 'Matéria-prima', valor: Number(props.custoMateriaPrima) || 0 },
    { chave: 'mao_de_obra', rotulo: 'Mão de obra', valor: Number(props.custoPorTipo.mao_de_obra) || 0 },
    { chave: 'indireto', rotulo: 'Custos indiretos', valor: Number(props.custoPorTipo.indireto) || 0 },
    { chave: 'outro', rotulo: 'Outros', valor: Number(props.custoPorTipo.outro) || 0 },
  ]

  return itens
    .filter((item) => item.valor > 0)
    .map((item) => ({
      ...item,
      percentual: total.value > 0 ? (item.valor / total.value) * 100 : 0,
    }))
})
</script>

<template>
  <div class="composicao">
    <div v-if="parcelas.length" class="barra" role="img" aria-label="Composição do custo">
      <div
        v-for="parcela in parcelas"
        :key="parcela.chave"
        class="barra__parcela"
        :class="`barra__parcela--${parcela.chave}`"
        :style="{ width: `${parcela.percentual}%` }"
        :title="`${parcela.rotulo}: ${formatarPercentual(parcela.percentual)}`"
      />
    </div>

    <!-- A mesma informação em texto: a barra sozinha não serve a leitor de tela -->
    <ul class="legenda">
      <li v-for="parcela in parcelas" :key="parcela.chave">
        <span class="legenda__cor" :class="`barra__parcela--${parcela.chave}`" aria-hidden="true" />
        <span class="legenda__rotulo">{{ parcela.rotulo }}</span>
        <span class="legenda__valor numero">{{ formatarMoeda(parcela.valor) }}</span>
        <span class="legenda__pct numero">{{ formatarPercentual(parcela.percentual) }}</span>
      </li>
      <li v-if="!parcelas.length" class="texto-secundario">Sem custos no período.</li>
    </ul>
  </div>
</template>

<style scoped>
.composicao {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
}

.barra {
  display: flex;
  height: 22px;
  border-radius: 999px;
  overflow: hidden;
  background: var(--cinza-100);
}

.barra__parcela {
  height: 100%;
  min-width: 2px;
}

.barra__parcela--materia_prima {
  background: var(--verde-700);
}
.barra__parcela--mao_de_obra {
  background: var(--azul-600);
}
.barra__parcela--indireto {
  background: var(--laranja-600);
}
.barra__parcela--outro {
  background: var(--cinza-500);
}

.legenda {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
}

.legenda li {
  display: grid;
  grid-template-columns: 14px minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 0.6rem;
  font-size: 0.9375rem;
}

.legenda__cor {
  width: 14px;
  height: 14px;
  border-radius: 4px;
}

.legenda__rotulo {
  color: var(--cinza-700);
}

.legenda__valor {
  font-weight: 600;
}

.legenda__pct {
  min-width: 62px;
  text-align: right;
  color: var(--cinza-500);
}
</style>
