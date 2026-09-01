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
 * Composição do custo, separada pelas duas naturezas.
 *
 * A matéria-prima é APURADA: sai da quantidade efetivamente consumida no lote
 * multiplicada pelo preço daquela compra. É medição, não rateio.
 *
 * Mão de obra e custos indiretos são ATRIBUÍDOS: energia e água são apuradas
 * em base mensal, e imputá-las a um lote depende de um critério de rateio que
 * o gestor escolhe. O sistema não arbitra esse critério — registra o valor
 * informado e deixa claro qual parcela é qual.
 */
const parcelas = computed(() => {
  const itens = [
    {
      chave: 'materia_prima',
      rotulo: 'Matéria-prima',
      natureza: 'apurado',
      valor: Number(props.custoMateriaPrima) || 0,
    },
    {
      chave: 'mao_de_obra',
      rotulo: 'Mão de obra',
      natureza: 'atribuido',
      valor: Number(props.custoPorTipo.mao_de_obra) || 0,
    },
    {
      chave: 'indireto',
      rotulo: 'Custos indiretos',
      natureza: 'atribuido',
      valor: Number(props.custoPorTipo.indireto) || 0,
    },
    {
      chave: 'outro',
      rotulo: 'Outros',
      natureza: 'atribuido',
      valor: Number(props.custoPorTipo.outro) || 0,
    },
  ]

  return itens
    .filter((item) => item.valor > 0)
    .map((item) => ({
      ...item,
      percentual: total.value > 0 ? (item.valor / total.value) * 100 : 0,
    }))
})

/**
 * Quanto do custo foi medido e quanto foi atribuído. É o número que responde
 * à pergunta "o quanto deste custo eu realmente sei?" — e que os controles
 * manuais não oferecem, porque apresentam um valor único e indiferenciado.
 */
const percentualApurado = computed(() =>
  total.value > 0 ? ((Number(props.custoMateriaPrima) || 0) / total.value) * 100 : null,
)

const percentualAtribuido = computed(() =>
  percentualApurado.value === null ? null : 100 - percentualApurado.value,
)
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
        <span class="legenda__rotulo">
          {{ parcela.rotulo }}
          <span class="natureza" :class="`natureza--${parcela.natureza}`">
            {{ parcela.natureza === 'apurado' ? 'apurado' : 'atribuído' }}
          </span>
        </span>
        <span class="legenda__valor numero">{{ formatarMoeda(parcela.valor) }}</span>
        <span class="legenda__pct numero">{{ formatarPercentual(parcela.percentual) }}</span>
      </li>
      <li v-if="!parcelas.length" class="texto-secundario">Sem custos no período.</li>
    </ul>

    <p v-if="percentualApurado !== null" class="natureza-resumo">
      <strong class="numero">{{ formatarPercentual(percentualApurado) }}</strong> do custo é
      <strong>apurado</strong> — medido a partir da matéria-prima consumida no lote.
      Os <strong class="numero">{{ formatarPercentual(percentualAtribuido) }}</strong> restantes são
      <strong>atribuídos</strong> pelo gestor, porque despesas como energia e água são apuradas por
      mês e sua imputação a um lote depende de um critério de rateio.
    </p>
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

/* Distingue o que foi medido do que foi informado pelo gestor */
.natureza {
  display: inline-block;
  margin-left: 0.4rem;
  padding: 0.05rem 0.45rem;
  border-radius: 999px;
  font-size: 0.6875rem;
  font-weight: 700;
  letter-spacing: 0.02em;
  text-transform: uppercase;
  border: 1px solid transparent;
}

.natureza--apurado {
  background: var(--verde-100);
  color: var(--verde-900);
  border-color: #a9d6bb;
}

.natureza--atribuido {
  background: var(--laranja-100);
  color: #7a3c06;
  border-color: #f5c98a;
}

.natureza-resumo {
  padding-top: 0.75rem;
  border-top: 1px solid var(--cinza-100);
  font-size: 0.8125rem;
  color: var(--cinza-700);
  line-height: 1.5;
}
</style>
