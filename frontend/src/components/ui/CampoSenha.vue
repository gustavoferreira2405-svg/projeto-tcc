<script setup>
import { computed, ref, useId } from 'vue'

const modelo = defineModel({ type: String, default: '' })

const props = defineProps({
  rotulo: { type: String, default: 'Senha' },
  erro: { type: String, default: '' },
  ajuda: { type: String, default: '' },
  autocomplete: { type: String, default: 'current-password' },
  obrigatorio: { type: Boolean, default: false },
  mostrarRequisitos: { type: Boolean, default: false },
  minimo: { type: Number, default: 8 },
})

const id = useId()
const visivel = ref(false)

const requisitos = computed(() => [
  { chave: 'tamanho', texto: `Pelo menos ${props.minimo} caracteres`, ok: modelo.value.length >= props.minimo },
  { chave: 'letra', texto: 'Uma letra', ok: /[A-Za-zÀ-ÿ]/.test(modelo.value) },
  { chave: 'numero', texto: 'Um número', ok: /\d/.test(modelo.value) },
])

const descrito = computed(() => {
  const partes = []
  if (props.erro) partes.push(`${id}-erro`)
  if (props.ajuda) partes.push(`${id}-ajuda`)
  if (props.mostrarRequisitos) partes.push(`${id}-requisitos`)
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
    <div class="senha">
      <input
        :id="id"
        v-model="modelo"
        class="campo__entrada senha__entrada"
        :type="visivel ? 'text' : 'password'"
        :autocomplete="autocomplete"
        :aria-invalid="Boolean(erro)"
        :aria-describedby="descrito"
      />
      <button
        v-if="modelo"
        class="senha__alternar"
        type="button"
        :aria-label="visivel ? 'Ocultar senha' : 'Mostrar senha'"
        :aria-pressed="visivel"
        @click="visivel = !visivel"
      >
        {{ visivel ? 'ocultar' : 'mostrar' }}
      </button>
    </div>
    <span v-if="ajuda" :id="`${id}-ajuda`" class="campo__ajuda">{{ ajuda }}</span>
    <ul v-if="mostrarRequisitos" :id="`${id}-requisitos`" class="requisitos" aria-live="polite">
      <li v-for="item in requisitos" :key="item.chave" :class="{ 'requisitos__item--ok': item.ok }">
        <svg class="requisitos__marca" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true" focusable="false">
          <path v-if="item.ok" d="m3.5 8.5 3 3 6-7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
          <circle v-else cx="8" cy="8" r="5" fill="none" stroke="currentColor" stroke-width="1.6" />
        </svg>
        {{ item.texto }}
        <span class="apenas-leitor">{{ item.ok ? '(atendido)' : '(pendente)' }}</span>
      </li>
    </ul>
    <span v-if="erro" :id="`${id}-erro`" class="campo__erro" role="alert">{{ erro }}</span>
  </div>
</template>

<style scoped>
.campo__obrigatorio {
  color: var(--vermelho-600);
}

.senha {
  position: relative;
}

.senha__entrada {
  padding-right: 5.25rem;
}

.senha__alternar {
  position: absolute;
  top: 50%;
  right: 0.4rem;
  transform: translateY(-50%);
  min-height: 32px;
  padding: 0.25rem 0.55rem;
  border: 0;
  border-radius: var(--raio-sm);
  background: none;
  font: inherit;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--verde-700);
  cursor: pointer;
}

.senha__alternar:hover {
  background: var(--verde-100);
}

.requisitos {
  display: flex;
  flex-wrap: wrap;
  gap: 0.35rem 1rem;
  margin: 0.15rem 0 0;
  padding: 0;
  list-style: none;
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.requisitos li {
  display: inline-flex;
  align-items: center;
  gap: 0.3rem;
}

.requisitos__marca {
  flex: none;
}

.requisitos__item--ok {
  color: var(--verde-700);
}
</style>
