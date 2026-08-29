<script setup>
import { computed, useId } from 'vue'

const modelo = defineModel({ type: [String, Number, Boolean], default: '' })

const props = defineProps({
  rotulo: { type: String, required: true },
  // Cada opção: { valor, rotulo }
  opcoes: { type: Array, default: () => [] },
  erro: { type: String, default: '' },
  ajuda: { type: String, default: '' },
  obrigatorio: { type: Boolean, default: false },
  placeholder: { type: String, default: '' },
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

    <select
      :id="id"
      v-model="modelo"
      class="campo__entrada"
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
    >
      <option v-if="placeholder" value="">{{ placeholder }}</option>
      <option v-for="opcao in opcoes" :key="String(opcao.valor)" :value="opcao.valor">
        {{ opcao.rotulo }}
      </option>
    </select>

    <span v-if="ajuda" :id="idAjuda" class="campo__ajuda">{{ ajuda }}</span>
    <span v-if="erro" :id="idErro" class="campo__erro" role="alert">{{ erro }}</span>
  </div>
</template>

<style scoped>
.campo__obrigatorio {
  color: var(--vermelho-600);
}
</style>
