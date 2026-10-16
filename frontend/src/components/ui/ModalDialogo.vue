<script setup>
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'

const props = defineProps({
  aberto: { type: Boolean, default: false },
  titulo: { type: String, required: true },
  larguraMaxima: { type: String, default: '520px' },
})

const emit = defineEmits(['fechar'])

const id = useId()
const painel = ref(null)
let focoAnterior = null

watch(
  () => props.aberto,
  async (aberto) => {
    if (aberto) {
      focoAnterior = document.activeElement
      document.body.style.overflow = 'hidden'
      await nextTick()
      const focavel = painel.value?.querySelector(
        'input, select, textarea, button:not([data-fechar])',
      )
      focavel?.focus()
    } else {
      document.body.style.overflow = ''
      const visivel = focoAnterior?.isConnected && focoAnterior.offsetParent !== null
      ;(visivel ? focoAnterior : document.getElementById('conteudo'))?.focus?.({ preventScroll: true })
      focoAnterior = null
    }
  },
)

onBeforeUnmount(() => {
  document.body.style.overflow = ''
})

function aoTeclar(evento) {
  if (evento.key === 'Escape') {
    emit('fechar')
    return
  }

  if (evento.key !== 'Tab') return

  const focaveis = painel.value?.querySelectorAll(
    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled])',
  )
  if (!focaveis?.length) return

  const primeiro = focaveis[0]
  const ultimo = focaveis[focaveis.length - 1]

  if (evento.shiftKey && document.activeElement === primeiro) {
    evento.preventDefault()
    ultimo.focus()
  } else if (!evento.shiftKey && document.activeElement === ultimo) {
    evento.preventDefault()
    primeiro.focus()
  }
}
</script>
<template>
  <Teleport to="body">
    <div
      v-if="aberto"
      class="mascara"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="`${id}-titulo`"
      @keydown="aoTeclar"
      @click.self="emit('fechar')"
    >
      <div ref="painel" class="painel" :style="{ maxWidth: larguraMaxima }">
        <header class="painel__topo">
          <h2 :id="`${id}-titulo`">{{ titulo }}</h2>
          <button
            class="painel__fechar"
            type="button"
            data-fechar
            aria-label="Fechar"
            @click="emit('fechar')"
          >
            <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
              <path d="m5 5 10 10M15 5 5 15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
            </svg>
          </button>
        </header>
        <div class="painel__corpo">
          <slot />
        </div>
        <footer v-if="$slots.acoes" class="painel__rodape">
          <slot name="acoes" />
        </footer>
      </div>
    </div>
  </Teleport>
</template>
<style scoped>
.mascara {
  position: fixed;
  inset: 0;
  z-index: 100;
  background: var(--veu);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 1rem;
  overflow-y: auto;
}

.painel {
  width: 100%;
  background: var(--branco);
  border-radius: var(--raio);
  box-shadow: var(--sombra-md);
  display: flex;
  flex-direction: column;
  max-height: calc(100vh - 2rem);
}

.painel__topo {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.25rem;
  border-bottom: 1px solid var(--cinza-300);
}

.painel__topo h2 {
  flex: 1;
  font-size: var(--tipo-secao);
}

.painel__fechar {
  display: inline-grid;
  place-items: center;
  min-width: var(--alvo);
  min-height: var(--alvo);
  background: transparent;
  border: none;
  border-radius: var(--raio-sm);
  color: var(--cinza-500);
  cursor: pointer;
}

.painel__fechar:hover {
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.painel__corpo {
  padding: 1.25rem;
  overflow-y: auto;
}

.painel__rodape {
  display: flex;
  justify-content: flex-end;
  gap: 0.75rem;
  padding: 1rem 1.25rem;
  border-top: 1px solid var(--cinza-300);
  background: var(--cinza-50);
  border-radius: 0 0 var(--raio) var(--raio);
}

@media (max-width: 560px) {
  .mascara {
    padding: 0;
    align-items: flex-end;
  }

  .painel {
    max-width: none !important;
    border-radius: var(--raio) var(--raio) 0 0;
    max-height: 92vh;
  }

  .painel__rodape {
    border-radius: 0;
  }

  .painel__rodape > * {
    flex: 1;
  }
}
</style>
