<script setup>
import { computed } from 'vue'

import { useAvisosStore } from '@/stores/avisos'

const avisos = useAvisosStore()

const comuns = computed(() => avisos.avisos.filter((a) => a.tipo !== 'erro'))
const erros = computed(() => avisos.avisos.filter((a) => a.tipo === 'erro'))

const icone = { sucesso: '✓', info: 'i', erro: '!' }
</script>

<template>
  <div class="avisos">
    <div role="status" aria-live="polite" class="avisos__pilha">
      <p v-for="aviso in comuns" :key="aviso.id" class="aviso" :class="`aviso--${aviso.tipo}`">
        <span class="aviso__icone" aria-hidden="true">{{ icone[aviso.tipo] }}</span>
        <span class="aviso__texto">{{ aviso.texto }}</span>
        <button class="aviso__fechar" type="button" aria-label="Fechar aviso" @click="avisos.remover(aviso.id)">
          <span aria-hidden="true">×</span>
        </button>
      </p>
    </div>
    <div role="alert" class="avisos__pilha">
      <p v-for="aviso in erros" :key="aviso.id" class="aviso aviso--erro">
        <span class="aviso__icone" aria-hidden="true">{{ icone.erro }}</span>
        <span class="aviso__texto">{{ aviso.texto }}</span>
        <button class="aviso__fechar" type="button" aria-label="Fechar aviso" @click="avisos.remover(aviso.id)">
          <span aria-hidden="true">×</span>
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
  display: inline-grid;
  place-items: center;
  width: 1.35rem;
  height: 1.35rem;
  flex-shrink: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.18);
  font-size: var(--tipo-meta);
  font-weight: 700;
}

.aviso--sucesso .aviso__icone {
  background: var(--verde-500);
}

.aviso__texto {
  flex: 1;
  font-size: var(--tipo-compacto);
  line-height: 1.4;
}

.aviso__fechar {
  display: inline-grid;
  place-items: center;
  width: 28px;
  height: 28px;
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
