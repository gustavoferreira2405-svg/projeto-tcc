<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, useId } from 'vue'

defineProps({
  opcoes: { type: Array, required: true },
  ocupado: { type: String, default: '' },
})

const emit = defineEmits(['escolher'])

const id = useId()
const aberto = ref(false)
const raiz = ref(null)
const gatilho = ref(null)
const itens = ref([])

async function alternar() {
  aberto.value = !aberto.value
  if (!aberto.value) return
  await nextTick()
  itens.value[0]?.focus()
}

function fechar(devolverFoco = false) {
  if (!aberto.value) return
  aberto.value = false
  if (devolverFoco) gatilho.value?.focus()
}

function escolher(opcao) {
  fechar(true)
  emit('escolher', opcao)
}

function moverFoco(passo) {
  const lista = itens.value.filter(Boolean)
  const atual = lista.indexOf(document.activeElement)
  lista[(atual + passo + lista.length) % lista.length]?.focus()
}

function aoSairDoFoco(evento) {
  if (!raiz.value?.contains(evento.relatedTarget)) fechar()
}

function aoClicarFora(evento) {
  if (!raiz.value?.contains(evento.target)) fechar()
}

onMounted(() => document.addEventListener('pointerdown', aoClicarFora))
onBeforeUnmount(() => document.removeEventListener('pointerdown', aoClicarFora))
</script>

<template>
  <div
    ref="raiz"
    class="exportar"
    @keydown.esc="fechar(true)"
    @keydown.down.prevent="aberto && moverFoco(1)"
    @keydown.up.prevent="aberto && moverFoco(-1)"
    @focusout="aoSairDoFoco"
  >
    <button
      ref="gatilho"
      class="botao botao--secundario exportar__gatilho"
      type="button"
      :aria-expanded="aberto"
      :aria-controls="`${id}-opcoes`"
      :aria-busy="Boolean(ocupado)"
      :disabled="Boolean(ocupado)"
      @click="alternar"
    >
      <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true">
        <path d="M10 3v9m0 0-3.5-3.5M10 12l3.5-3.5M4 14v2h12v-2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
      {{ ocupado ? 'Gerando o arquivo…' : 'Exportar' }}
    </button>

    <div v-show="aberto" :id="`${id}-opcoes`" class="exportar__painel">
      <p class="exportar__nota">Usa o período e o produto escolhidos nos filtros.</p>
      <ul class="exportar__lista">
        <li v-for="(opcao, indice) in opcoes" :key="opcao.chave">
          <button
            :ref="(el) => (itens[indice] = el)"
            class="exportar__opcao"
            type="button"
            @click="escolher(opcao)"
          >
            <span class="exportar__linha">
              <span class="exportar__rotulo">{{ opcao.rotulo }}</span>
              <span class="exportar__formato">{{ opcao.formato }}</span>
            </span>
            <span class="exportar__descricao">{{ opcao.descricao }}</span>
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>

<style scoped>
.exportar {
  position: relative;
}

.exportar__gatilho {
  width: 100%;
  white-space: nowrap;
}

.exportar__painel {
  position: absolute;
  top: calc(100% + 0.4rem);
  right: 0;
  z-index: 20;
  width: min(22rem, calc(100vw - 2rem));
  padding: 0.5rem;
  background: var(--branco);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  box-shadow: var(--sombra-md);
}

.exportar__nota {
  padding: 0.35rem 0.6rem 0.5rem;
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.exportar__lista {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.exportar__opcao {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  width: 100%;
  min-height: var(--alvo);
  padding: 0.6rem;
  border: 0;
  border-radius: var(--raio-sm);
  background: none;
  font: inherit;
  text-align: left;
  color: var(--cinza-900);
  cursor: pointer;
}

.exportar__opcao:hover,
.exportar__opcao:focus-visible {
  background: var(--verde-100);
}

.exportar__linha {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.75rem;
}

.exportar__rotulo {
  font-weight: 600;
}

.exportar__formato {
  padding: 0.05rem 0.45rem;
  border-radius: 999px;
  background: var(--cinza-100);
  font-size: var(--tipo-mini);
  font-weight: 700;
  color: var(--cinza-700);
}

.exportar__descricao {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

@media (max-width: 560px) {
  .exportar__painel {
    left: 0;
    right: auto;
  }
}
</style>
