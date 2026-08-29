<script setup>
import { computed, useId } from 'vue'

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
})

const id = useId()
const idErro = computed(() => `${id}-erro`)
const idAjuda = computed(() => `${id}-ajuda`)

const descrito = computed(() => {
  const partes = []
  if (props.erro) partes.push(idErro.value)
  if (props.ajuda) partes.push(idAjuda.value)
  return partes.length ? partes.join(' ') : undefined
})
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
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
    />
    <input
      v-else
      :id="id"
      v-model="modelo"
      class="campo__entrada"
      :type="tipo"
      :step="passo"
      :inputmode="inputmode"
      :autocomplete="autocomplete"
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
    />

    <span v-if="ajuda" :id="idAjuda" class="campo__ajuda">{{ ajuda }}</span>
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
</style>
