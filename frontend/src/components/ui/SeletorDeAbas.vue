<script setup>
import { nextTick, ref, useId } from 'vue'

const modelo = defineModel({ type: String, required: true })

const props = defineProps({
  abas: { type: Array, required: true },
  rotulo: { type: String, required: true },
  variante: { type: String, default: 'segmentada' },
})

const id = useId()
const botoes = ref([])

const idAba = (valor) => `${id}-aba-${valor}`
const idPainel = `${id}-painel`

async function ativar(indice) {
  const aba = props.abas[indice]
  if (!aba) return
  modelo.value = aba.valor
  await nextTick()
  botoes.value[indice]?.focus()
}

function aoTeclar(evento, indice) {
  const ultimo = props.abas.length - 1
  const destino = {
    ArrowRight: indice === ultimo ? 0 : indice + 1,
    ArrowLeft: indice === 0 ? ultimo : indice - 1,
    Home: 0,
    End: ultimo,
  }[evento.key]

  if (destino === undefined) return
  evento.preventDefault()
  ativar(destino)
}
</script>

<template>
  <div class="seletor" :class="`seletor--${variante}`">
    <div class="seletor__lista" role="tablist" :aria-label="rotulo">
      <button
        v-for="(aba, indice) in abas"
        :id="idAba(aba.valor)"
        :key="aba.valor"
        :ref="(el) => (botoes[indice] = el)"
        class="seletor__aba"
        :class="{ 'seletor__aba--ativa': modelo === aba.valor }"
        type="button"
        role="tab"
        :aria-selected="modelo === aba.valor"
        :aria-controls="idPainel"
        :tabindex="modelo === aba.valor ? 0 : -1"
        @click="ativar(indice)"
        @keydown="aoTeclar($event, indice)"
      >
        {{ aba.rotulo }}
      </button>
    </div>
    <div :id="idPainel" class="seletor__painel" role="tabpanel" :aria-labelledby="idAba(modelo)" tabindex="-1">
      <slot />
    </div>
  </div>
</template>

<style scoped>
.seletor {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.seletor__painel {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.seletor__painel:focus {
  outline: none;
}

.seletor__aba {
  border: 0;
  background: none;
  font: inherit;
  font-weight: 600;
  cursor: pointer;
  white-space: nowrap;
}

.seletor--segmentada .seletor__lista {
  display: inline-flex;
  flex-wrap: wrap;
  align-self: flex-start;
  gap: 0.25rem;
  padding: 0.25rem;
  border-radius: var(--raio);
  background: var(--cinza-100);
}

.seletor--segmentada .seletor__aba {
  min-height: 40px;
  padding: 0 1rem;
  border: 1px solid transparent;
  border-radius: var(--raio-sm);
  color: var(--cinza-700);
}

.seletor--segmentada .seletor__aba:hover:not(.seletor__aba--ativa) {
  color: var(--verde-900);
}

.seletor--segmentada .seletor__aba--ativa {
  border-color: var(--cinza-300);
  background: var(--branco);
  color: var(--verde-900);
}

.seletor--sublinhada .seletor__lista {
  display: flex;
  gap: 0.35rem;
  overflow-x: auto;
  border-bottom: 1px solid var(--borda);
}

.seletor--sublinhada .seletor__aba {
  min-height: var(--alvo);
  padding: 0 1rem;
  border-bottom: 3px solid transparent;
  color: var(--cinza-500);
}

.seletor--sublinhada .seletor__aba:hover {
  color: var(--cinza-900);
}

.seletor--sublinhada .seletor__aba--ativa {
  color: var(--verde-900);
  border-bottom-color: var(--verde-700);
}

@media (max-width: 720px) {
  .seletor--segmentada .seletor__aba {
    min-height: var(--alvo);
  }
}

@media (max-width: 600px) {
  .seletor--sublinhada .seletor__lista {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.25rem;
    padding: 0.25rem;
    overflow: visible;
    border-bottom: 0;
    border-radius: var(--raio);
    background: var(--cinza-100);
  }

  .seletor--sublinhada .seletor__aba {
    padding: 0.4rem 0.6rem;
    border-bottom: 0;
    border-radius: var(--raio-sm);
    line-height: 1.25;
    white-space: normal;
    color: var(--cinza-700);
  }

  .seletor--sublinhada .seletor__aba--ativa {
    background: var(--branco);
    color: var(--verde-900);
    box-shadow: var(--sombra);
  }
}
</style>
