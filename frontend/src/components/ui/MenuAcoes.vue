<script setup>
import { nextTick, onBeforeUnmount, ref, useId } from 'vue'

defineProps({
  rotulo: { type: String, required: true },
})

const id = useId()
const aberto = ref(false)
const gatilho = ref(null)
const painel = ref(null)
const posicao = ref({})

function posicionar() {
  const caixa = gatilho.value?.getBoundingClientRect()
  if (!caixa) return
  const abaixo = window.innerHeight - caixa.bottom
  posicao.value = {
    right: `${Math.max(8, window.innerWidth - caixa.right)}px`,
    ...(abaixo < 200
      ? { bottom: `${window.innerHeight - caixa.top + 4}px` }
      : { top: `${caixa.bottom + 4}px` }),
  }
}

function aoTocarFora(evento) {
  if (gatilho.value?.contains(evento.target) || painel.value?.contains(evento.target)) return
  fechar()
}

function aoRolar() {
  fechar()
}

function escutar(ligar) {
  const metodo = ligar ? 'addEventListener' : 'removeEventListener'
  document[metodo]('pointerdown', aoTocarFora)
  window[metodo]('scroll', aoRolar, true)
  window[metodo]('resize', aoRolar)
}

async function abrir() {
  posicionar()
  aberto.value = true
  escutar(true)
  await nextTick()
  painel.value?.querySelector('button:not(:disabled), a')?.focus()
}

function fechar(devolverFoco = false) {
  if (!aberto.value) return
  aberto.value = false
  escutar(false)
  if (devolverFoco) gatilho.value?.focus()
}

function alternar() {
  if (aberto.value) fechar()
  else abrir()
}

function moverFoco(passo) {
  const itens = [...(painel.value?.querySelectorAll('button:not(:disabled), a') ?? [])]
  const atual = itens.indexOf(document.activeElement)
  itens[(atual + passo + itens.length) % itens.length]?.focus()
}

onBeforeUnmount(() => escutar(false))

defineExpose({ fechar })
</script>

<template>
  <span class="menu-acoes" @keydown.esc.stop="fechar(true)">
    <button
      ref="gatilho"
      class="menu-acoes__gatilho"
      type="button"
      :aria-expanded="aberto"
      :aria-controls="id"
      @click="alternar"
    >
      <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true">
        <circle cx="4.5" cy="10" r="1.5" fill="currentColor" />
        <circle cx="10" cy="10" r="1.5" fill="currentColor" />
        <circle cx="15.5" cy="10" r="1.5" fill="currentColor" />
      </svg>
      <span class="apenas-leitor">Mais ações para {{ rotulo }}</span>
    </button>
    <Teleport to="body">
      <div
        v-if="aberto"
        :id="id"
        ref="painel"
        class="menu-acoes__painel"
        :style="posicao"
        @keydown.down.prevent="moverFoco(1)"
        @keydown.up.prevent="moverFoco(-1)"
        @keydown.esc.stop="fechar(true)"
        @click="fechar()"
      >
        <slot />
      </div>
    </Teleport>
  </span>
</template>

<style scoped>
.menu-acoes {
  display: inline-flex;
}

.menu-acoes__gatilho {
  display: inline-grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 1px solid transparent;
  border-radius: var(--raio-sm);
  background: transparent;
  color: var(--cinza-700);
  cursor: pointer;
}

.menu-acoes__gatilho:hover,
.menu-acoes__gatilho[aria-expanded='true'] {
  border-color: var(--cinza-300);
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.menu-acoes__painel {
  position: fixed;
  z-index: 60;
  display: grid;
  min-width: 220px;
  max-width: 300px;
  padding: var(--espaco-1);
  background: var(--branco);
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  box-shadow: var(--sombra-md);
}

.menu-acoes__painel :deep(.menu-acoes__item) {
  display: flex;
  align-items: center;
  min-height: 40px;
  padding: 0 var(--espaco-3);
  border: none;
  border-radius: var(--raio-sm);
  background: transparent;
  color: var(--cinza-900);
  font: inherit;
  font-size: var(--tipo-compacto);
  text-align: left;
  text-decoration: none;
  cursor: pointer;
}

.menu-acoes__painel :deep(.menu-acoes__item:hover:not(:disabled)) {
  background: var(--verde-100);
}

.menu-acoes__painel :deep(.menu-acoes__item--perigo) {
  color: var(--vermelho-600);
  font-weight: 600;
}

.menu-acoes__painel :deep(.menu-acoes__item--perigo:hover:not(:disabled)) {
  background: var(--vermelho-100);
}

.menu-acoes__painel :deep(.menu-acoes__nota) {
  max-width: 280px;
  padding: var(--espaco-2) var(--espaco-3);
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

@media (max-width: 720px) {
  .menu-acoes__gatilho {
    width: var(--alvo);
    height: var(--alvo);
    border-color: var(--cinza-300);
  }

  .menu-acoes__painel :deep(.menu-acoes__item) {
    min-height: var(--alvo);
  }
}
</style>
