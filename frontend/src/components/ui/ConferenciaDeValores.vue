<script setup>
import { nextTick, onMounted, ref, useId, watch } from 'vue'

const props = defineProps({
  avisos: { type: Array, required: true },
  seletor: { type: String, required: true },
  acao: { type: String, required: true },
})

const titulo = ref(null)
const idDoTitulo = useId()
const rotulos = ref({})

function campoDoAviso(campo) {
  return document.querySelector(`${props.seletor} [data-campo="${campo}"]`)
}

function rotuloDo(campo) {
  const rotulo = campoDoAviso(campo)?.querySelector('label')
  return rotulo?.firstChild?.textContent?.trim() || 'o campo'
}

async function mostrar() {
  await nextTick()
  rotulos.value = Object.fromEntries(props.avisos.map((aviso) => [aviso.campo, rotuloDo(aviso.campo)]))
  titulo.value?.scrollIntoView({ block: 'center' })
  titulo.value?.focus({ preventScroll: true })
}

function irPara(campo) {
  const entrada = campoDoAviso(campo)?.querySelector('input, textarea, select')
  entrada?.scrollIntoView({ block: 'center' })
  entrada?.focus({ preventScroll: true })
}

onMounted(mostrar)
watch(() => props.avisos, mostrar)
</script>

<template>
  <section class="alerta alerta--atencao conferencia" role="alert" :aria-labelledby="idDoTitulo">
    <p :id="idDoTitulo" ref="titulo" class="conferencia__titulo" tabindex="-1">
      <span class="alerta__rotulo">Confira antes de salvar</span>
    </p>
    <ul class="conferencia__lista">
      <li v-for="aviso in avisos" :key="aviso.codigo" class="conferencia__aviso">
        <p>{{ aviso.mensagem }}</p>
        <a :href="`#${aviso.campo}`" class="conferencia__link" @click.prevent="irPara(aviso.campo)">
          Ir para {{ rotulos[aviso.campo] ?? 'o campo' }}
        </a>
      </li>
    </ul>
    <p class="conferencia__fim">Se os valores estão certos, use <strong>{{ acao }}</strong>.</p>
  </section>
</template>

<style scoped>
.conferencia {
  display: grid;
  gap: var(--espaco-2);
}

.conferencia__titulo:focus {
  outline: 2px solid var(--atencao-texto);
  outline-offset: 2px;
}

.conferencia__lista {
  display: grid;
  gap: var(--espaco-2);
  margin: 0;
  padding: 0;
  list-style: none;
}

.conferencia__aviso {
  display: grid;
  gap: var(--espaco-1);
}

.conferencia__aviso p,
.conferencia__fim {
  margin: 0;
}

.conferencia__link {
  display: inline-flex;
  align-items: center;
  justify-self: start;
  min-height: 32px;
  color: var(--atencao-texto);
  font-weight: 600;
}

@media (max-width: 720px) {
  .conferencia__link {
    min-height: var(--alvo);
  }
}
</style>
