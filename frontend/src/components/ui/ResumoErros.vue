<script setup>
import { computed, nextTick, ref, watch } from 'vue'

const props = defineProps({
  erros: { type: Object, default: () => ({}) },
  mensagem: { type: String, default: '' },
  seletor: { type: String, default: '#conteudo form' },
})

const campos = ref([])

const titulo = computed(() => {
  const total = campos.value.length
  if (!total) return props.mensagem
  return total === 1 ? '1 campo precisa de correção.' : `${total} campos precisam de correção.`
})

function rotuloDo(raiz, campo) {
  const rotulo = raiz.querySelector(`label[for="${campo.id}"]`)
  const texto = rotulo?.firstChild?.textContent?.trim()
  return texto || campo.getAttribute('aria-label') || 'Campo sem nome'
}

watch(
  () => props.erros,
  async () => {
    await nextTick()
    const raiz = document.querySelector(props.seletor)
    campos.value = raiz
      ? [...raiz.querySelectorAll('[aria-invalid="true"][id]')].map((campo) => ({
          id: campo.id,
          rotulo: rotuloDo(raiz, campo),
        }))
      : []
  },
  { immediate: true, deep: true },
)

function irPara(id) {
  const campo = document.getElementById(id)
  campo?.scrollIntoView({ block: 'center' })
  campo?.focus({ preventScroll: true })
}
</script>

<template>
  <div v-if="titulo" class="alerta alerta--erro resumo-erros" role="alert">
    <p class="resumo-erros__titulo">{{ titulo }}</p>
    <ul v-if="campos.length" class="resumo-erros__lista">
      <li v-for="campo in campos" :key="campo.id">
        <a :href="`#${campo.id}`" @click.prevent="irPara(campo.id)">{{ campo.rotulo }}</a>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.resumo-erros {
  display: grid;
  gap: var(--espaco-1);
}

.resumo-erros__titulo {
  font-weight: 700;
}

.resumo-erros__lista {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-1) var(--espaco-4);
  margin: 0;
  padding: 0;
  list-style: none;
}

.resumo-erros__lista a {
  display: inline-flex;
  align-items: center;
  min-height: 32px;
  color: var(--erro-texto);
  font-weight: 600;
}

@media (max-width: 720px) {
  .resumo-erros__lista a {
    min-height: var(--alvo);
  }
}
</style>
