<script setup>
import { computed } from 'vue'

import MenuAcoes from '@/components/ui/MenuAcoes.vue'

const props = defineProps({
  rotulo: { type: String, required: true },
  acoes: { type: Object, default: () => ({}) },
  ver: { type: [Object, String], default: null },
  rotuloVer: { type: String, default: 'Ver' },
  editar: { type: [Object, String], default: null },
  ativo: { type: Boolean, default: null },
  rotuloExcluir: { type: String, default: 'Excluir' },
  iconeExcluir: { type: String, default: 'lixeira' },
  rotuloEtiqueta: { type: String, default: null },
})

const emit = defineEmits(['editar', 'excluir', 'alternar-situacao', 'etiqueta'])

const mostrarVer = computed(() => Boolean(props.acoes?.ver && props.ver))
const mostrarEditar = computed(() => Boolean(props.acoes?.editar))
const mostrarSituacao = computed(() => Boolean(props.acoes?.editar) && props.ativo !== null)
const mostrarEtiqueta = computed(() => Boolean(props.acoes?.etiqueta && props.rotuloEtiqueta))
const mostrarExcluir = computed(() => Boolean(props.acoes?.excluir))
const rotuloSituacao = computed(() => (props.ativo ? 'Inativar' : 'Reativar'))
const temAlguma = computed(
  () =>
    mostrarVer.value || mostrarEditar.value || mostrarSituacao.value || mostrarEtiqueta.value || mostrarExcluir.value,
)
</script>

<template>
  <div v-if="temAlguma" class="acoes-linha">
    <div class="acoes-linha__botoes">
      <RouterLink v-if="mostrarVer" class="acao" :to="ver" :aria-label="`${rotuloVer} ${rotulo}`">
        <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
          <path d="M1.8 10S5 4.5 10 4.5 18.2 10 18.2 10 15 15.5 10 15.5 1.8 10 1.8 10Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
          <circle cx="10" cy="10" r="2.6" fill="none" stroke="currentColor" stroke-width="1.7" />
        </svg>
        <span class="acao__dica" aria-hidden="true">{{ rotuloVer }}</span>
      </RouterLink>

      <template v-if="mostrarEditar">
        <RouterLink v-if="editar" class="acao" :to="editar" :aria-label="`Editar ${rotulo}`">
          <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
            <path d="M3.5 16.5h3.2l9-9-3.2-3.2-9 9z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
            <path d="m11 6 3 3" fill="none" stroke="currentColor" stroke-width="1.7" />
          </svg>
          <span class="acao__dica" aria-hidden="true">Editar</span>
        </RouterLink>
        <button v-else class="acao" type="button" :aria-label="`Editar ${rotulo}`" @click="emit('editar')">
          <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
            <path d="M3.5 16.5h3.2l9-9-3.2-3.2-9 9z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
            <path d="m11 6 3 3" fill="none" stroke="currentColor" stroke-width="1.7" />
          </svg>
          <span class="acao__dica" aria-hidden="true">Editar</span>
        </button>
      </template>

      <button
        v-if="mostrarSituacao"
        class="acao"
        type="button"
        :aria-label="`${rotuloSituacao} ${rotulo}`"
        @click="emit('alternar-situacao')"
      >
        <svg v-if="ativo" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
          <circle cx="10" cy="10" r="7" fill="none" stroke="currentColor" stroke-width="1.7" />
          <path d="M7.2 7.2v5.6M12.8 7.2v5.6" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" />
        </svg>
        <svg v-else viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
          <path d="M15.6 7.3A6.5 6.5 0 1 0 16.4 11" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
          <path d="M16.2 3.6v3.9h-3.9" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <span class="acao__dica" aria-hidden="true">{{ rotuloSituacao }}</span>
      </button>

      <button v-if="mostrarEtiqueta" class="acao" type="button" :aria-label="rotuloEtiqueta" @click="emit('etiqueta')">
        <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
          <path d="M5.5 7.5v-4h9v4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
          <path d="M5.5 14.5h-2v-7h13v7h-2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
          <path d="M5.5 11.5h9v5h-9z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" />
        </svg>
        <span class="acao__dica" aria-hidden="true">Imprimir etiqueta</span>
      </button>

      <template v-if="mostrarExcluir">
        <span class="acoes-linha__separador" aria-hidden="true" />
        <button
          class="acao acao--perigo"
          type="button"
          :aria-label="`${rotuloExcluir} ${rotulo}`"
          @click="emit('excluir')"
        >
          <svg v-if="iconeExcluir === 'bloquear'" viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
            <circle cx="10" cy="10" r="7" fill="none" stroke="currentColor" stroke-width="1.7" />
            <path d="m5.2 14.8 9.6-9.6" fill="none" stroke="currentColor" stroke-width="1.7" />
          </svg>
          <svg v-else viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
            <path d="M3.5 5.5h13M8 5.5V3.8h4v1.7M5.2 5.5l.8 11h8l.8-11" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" />
            <path d="M8.5 8.5v5M11.5 8.5v5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
          </svg>
          <span class="acao__dica" aria-hidden="true">{{ rotuloExcluir }}</span>
        </button>
      </template>
    </div>

    <MenuAcoes class="acoes-linha__menu" :rotulo="rotulo">
      <RouterLink v-if="mostrarVer" class="menu-acoes__item" :to="ver">{{ rotuloVer }}</RouterLink>
      <template v-if="mostrarEditar">
        <RouterLink v-if="editar" class="menu-acoes__item" :to="editar">Editar</RouterLink>
        <button v-else class="menu-acoes__item" type="button" @click="emit('editar')">Editar</button>
      </template>
      <button v-if="mostrarSituacao" class="menu-acoes__item" type="button" @click="emit('alternar-situacao')">
        {{ rotuloSituacao }}
      </button>
      <button v-if="mostrarEtiqueta" class="menu-acoes__item" type="button" @click="emit('etiqueta')">
        Imprimir etiqueta
      </button>
      <button
        v-if="mostrarExcluir"
        class="menu-acoes__item menu-acoes__item--perigo"
        type="button"
        @click="emit('excluir')"
      >
        {{ rotuloExcluir }}
      </button>
    </MenuAcoes>
  </div>
</template>

<style scoped>
.acoes-linha {
  display: inline-flex;
  justify-content: flex-end;
}

.acoes-linha__botoes {
  display: inline-flex;
  align-items: center;
  gap: 2px;
}

.acoes-linha__menu {
  display: none;
}

.acoes-linha__separador {
  width: 1px;
  height: 24px;
  margin: 0 var(--espaco-2);
  background: var(--cinza-300);
}

.acao {
  position: relative;
  display: inline-grid;
  place-items: center;
  width: var(--alvo);
  height: var(--alvo);
  border: 1px solid transparent;
  border-radius: var(--raio-sm);
  background: transparent;
  color: var(--cinza-700);
  cursor: pointer;
  text-decoration: none;
}

.acao:hover {
  border-color: var(--cinza-300);
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.acao--perigo {
  color: var(--vermelho-600);
}

.acao--perigo:hover {
  border-color: var(--erro-borda);
  background: var(--vermelho-100);
  color: var(--vermelho-700);
}

.acao__dica {
  position: absolute;
  bottom: calc(100% + 4px);
  left: 50%;
  z-index: 5;
  padding: 3px 8px;
  border-radius: 3px;
  background: var(--cinza-900);
  color: var(--branco);
  font-size: var(--tipo-mini);
  font-weight: 600;
  font-stretch: 100%;
  line-height: 1.4;
  white-space: nowrap;
  pointer-events: none;
  opacity: 0;
  transform: translateX(-50%);
  transition: opacity 0.12s ease-out 0.15s;
}

.acao:hover .acao__dica,
.acao:focus-visible .acao__dica {
  opacity: 1;
  transition-delay: 0s;
}

@media (prefers-reduced-motion: reduce) {
  .acao__dica {
    transition: none;
  }
}

@media (max-width: 768px) {
  .acoes-linha__botoes {
    display: none;
  }

  .acoes-linha__menu {
    display: inline-flex;
  }
}
</style>
