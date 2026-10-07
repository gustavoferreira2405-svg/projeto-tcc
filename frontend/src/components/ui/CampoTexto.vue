<script setup>
import { computed, useId } from 'vue'

import { aplicarMascara } from '@/composables/useMascara'

const modelo = defineModel({ type: [String, Number], default: '' })

const props = defineProps({
  rotulo: { type: String, required: true },
  tipo: { type: String, default: 'text' },
  erro: { type: String, default: '' },
  ajuda: { type: String, default: '' },
  obrigatorio: { type: Boolean, default: false },
  multilinha: { type: Boolean, default: false },
  autocomplete: { type: String, default: 'off' },
  inputmode: { type: String, default: undefined },
  passo: { type: String, default: undefined },
  limiteCaracteres: { type: Number, default: undefined },
  minimo: { type: [String, Number], default: undefined },
  maximo: { type: [String, Number], default: undefined },
  sugestoes: { type: Array, default: () => [] },
  mascara: { type: String, default: undefined },
  placeholder: { type: String, default: undefined },
})

const inputmodePadrao = { cnpj: 'text', cep: 'numeric', telefone: 'tel' }

const modoDeEntrada = computed(() => props.inputmode ?? inputmodePadrao[props.mascara])

function aoEntrar(evento) {
  const alvo = evento.target
  const valor = props.mascara ? aplicarMascara(props.mascara, alvo.value) : alvo.value

  if (alvo.value !== valor) alvo.value = valor
  modelo.value = valor
}

const id = useId()
const idErro = computed(() => `${id}-erro`)
const idAjuda = computed(() => `${id}-ajuda`)
const idContador = computed(() => `${id}-contador`)
const idLista = computed(() => `${id}-lista`)

const usados = computed(() => String(modelo.value ?? '').length)

const mostrarContador = computed(
  () => props.limiteCaracteres !== undefined && usados.value >= props.limiteCaracteres * 0.8,
)

const noLimite = computed(
  () => props.limiteCaracteres !== undefined && usados.value >= props.limiteCaracteres,
)

const descrito = computed(() => {
  const partes = []
  if (props.erro) partes.push(idErro.value)
  if (props.ajuda) partes.push(idAjuda.value)
  if (mostrarContador.value) partes.push(idContador.value)
  return partes.length ? partes.join(' ') : undefined
})

const bloqueiaNegativo = computed(
  () => props.tipo === 'number' && props.minimo !== undefined && Number(props.minimo) >= 0,
)

function aoDigitar(evento) {
  if (!bloqueiaNegativo.value) return
  if (['-', '+', 'e', 'E'].includes(evento.key)) evento.preventDefault()
}

function aoColar(evento) {
  if (!bloqueiaNegativo.value) return
  const texto = evento.clipboardData?.getData('text') ?? ''
  if (/[-+eE]/.test(texto)) evento.preventDefault()
}
</script>
<template>
  <div class="campo">
    <label class="campo__rotulo" :for="id">
      {{ rotulo }}
      <span v-if="obrigatorio" class="campo__obrigatorio" aria-hidden="true">*</span>
      <span v-if="obrigatorio" class="apenas-leitor">(obrigatório)</span>
    </label>
    <textarea
      v-if="multilinha"
      :id="id"
      v-model="modelo"
      class="campo__entrada campo__entrada--area"
      rows="3"
      :maxlength="limiteCaracteres"
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
    />
    <input
      v-else
      :id="id"
      :value="modelo"
      class="campo__entrada"
      :type="tipo"
      :step="passo"
      :min="minimo"
      :max="maximo"
      :maxlength="limiteCaracteres"
      :inputmode="modoDeEntrada"
      :autocomplete="autocomplete"
      :placeholder="placeholder"
      @input="aoEntrar"
      :list="sugestoes.length ? idLista : undefined"
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
      @keydown="aoDigitar"
      @paste="aoColar"
    />
    <datalist v-if="sugestoes.length" :id="idLista">
      <option v-for="sugestao in sugestoes" :key="sugestao" :value="sugestao" />
    </datalist>
    <span v-if="ajuda" :id="idAjuda" class="campo__ajuda">{{ ajuda }}</span>
    <span
      v-if="mostrarContador"
      :id="idContador"
      class="campo__contador"
      :class="{ 'campo__contador--limite': noLimite }"
      aria-live="polite"
    >
      {{ usados }} de {{ limiteCaracteres }} caracteres
      <template v-if="noLimite">, limite atingido</template>
    </span>
    <span v-if="erro" :id="idErro" class="campo__erro" role="alert">{{ erro }}</span>
  </div>
</template>
<style scoped>
.campo__entrada--area {
  min-height: 84px;
  padding: 0.6rem 0.75rem;
  resize: vertical;
  font-family: inherit;
}

.campo__obrigatorio {
  color: var(--vermelho-600);
}

.campo__contador {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.campo__contador--limite {
  color: var(--vermelho-600);
  font-weight: 600;
}
</style>
