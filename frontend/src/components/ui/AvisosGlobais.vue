<script setup>
import { computed } from 'vue'

import { useAvisosStore } from '@/stores/avisos'

const avisos = useAvisosStore()

const comuns = computed(() => avisos.avisos.filter((a) => a.tipo !== 'erro'))
const erros = computed(() => avisos.avisos.filter((a) => a.tipo === 'erro'))
</script>

<template>
  <div class="avisos">
    <div role="status" aria-live="polite" class="avisos__pilha">
      <p v-for="aviso in comuns" :key="aviso.id" class="aviso" :class="`aviso--${aviso.tipo}`">
        <svg class="aviso__icone" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
          <circle cx="10" cy="10" r="10" fill="currentColor" />
          <path v-if="aviso.tipo === 'sucesso'" d="m6 10.2 2.6 2.6L14 7.4" fill="none" stroke="var(--fundo-icone)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
          <path v-else-if="aviso.tipo === 'erro'" d="M10 5.5v5.5m0 3.2v.1" fill="none" stroke="var(--fundo-icone)" stroke-width="2.2" stroke-linecap="round" />
          <path v-else d="M10 9v5.5m0-8.7v.1" fill="none" stroke="var(--fundo-icone)" stroke-width="2.2" stroke-linecap="round" />
        </svg>
        <span class="aviso__texto">{{ aviso.texto }}</span>
        <button class="aviso__fechar" type="button" aria-label="Fechar aviso" @click="avisos.remover(aviso.id)">
          <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
            <path d="m4 4 8 8m0-8-8 8" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
          </svg>
        </button>
      </p>
    </div>
    <div role="alert" class="avisos__pilha">
      <p v-for="aviso in erros" :key="aviso.id" class="aviso aviso--erro">
        <svg class="aviso__icone" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
          <circle cx="10" cy="10" r="10" fill="currentColor" />
          <path d="M10 5.5v5.5m0 3.2v.1" fill="none" stroke="var(--fundo-icone)" stroke-width="2.2" stroke-linecap="round" />
        </svg>
        <span class="aviso__texto">{{ aviso.texto }}</span>
        <button class="aviso__fechar" type="button" aria-label="Fechar aviso" @click="avisos.remover(aviso.id)">
          <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
            <path d="m4 4 8 8m0-8-8 8" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" />
          </svg>
        </button>
      </p>
    </div>
  </div>
</template>

<style scoped>
.avisos {
  position: fixed;
  right: 1.25rem;
  bottom: 1.25rem;
  z-index: 60;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  width: min(380px, calc(100vw - 2.5rem));
  pointer-events: none;
}

.avisos__pilha {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.aviso {
  display: flex;
  align-items: flex-start;
  gap: 0.65rem;
  margin: 0;
  padding: 0.8rem 0.6rem 0.8rem 0.9rem;
  border-radius: var(--raio);
  background: var(--cinza-900);
  color: var(--branco);
  box-shadow: var(--sombra-md);
  pointer-events: auto;
  animation: entrar 0.18s ease-out;
}

.aviso--erro {
  background: var(--vermelho-600);
}

.aviso__icone {
  --fundo-icone: var(--branco);
  flex-shrink: 0;
  margin-top: 0.0625rem;
  color: rgba(255, 255, 255, 0.18);
}

.aviso--sucesso .aviso__icone {
  color: var(--verde-500);
}

.aviso__texto {
  flex: 1;
  font-size: var(--tipo-compacto);
  line-height: 1.4;
}

.aviso__fechar {
  display: inline-grid;
  place-items: center;
  width: 32px;
  height: 32px;
  margin: -0.375rem 0;
  flex-shrink: 0;
  border: 0;
  border-radius: var(--raio-sm);
  background: none;
  color: inherit;
  font-size: var(--tipo-secao);
  line-height: 1;
  cursor: pointer;
  opacity: 0.8;
}

.aviso__fechar:hover {
  opacity: 1;
  background: rgba(255, 255, 255, 0.12);
}

@keyframes entrar {
  from {
    opacity: 0;
    transform: translateY(8px);
  }
}

@media (prefers-reduced-motion: reduce) {
  .aviso {
    animation: none;
  }
}

@media (max-width: 560px) {
  .avisos {
    right: 0.75rem;
    left: 0.75rem;
    bottom: 0.75rem;
    width: auto;
  }
}
</style>
