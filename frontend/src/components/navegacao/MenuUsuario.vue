<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { useRoute } from 'vue-router'

import IconeNavegacao from '@/components/ui/IconeNavegacao.vue'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({
  itens: { type: Array, required: true },
})

const emit = defineEmits(['sair'])

const auth = useAuthStore()
const route = useRoute()
const id = useId()
const raiz = ref(null)
const painel = ref(null)
const aberto = ref(false)

const iniciais = computed(() =>
  (auth.usuario?.nome ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte[0].toUpperCase())
    .join(''),
)

async function alternar() {
  aberto.value = !aberto.value
  if (!aberto.value) return
  await nextTick()
  painel.value?.querySelector('a, button')?.focus()
}

function fechar(devolverFoco = false) {
  if (!aberto.value) return
  aberto.value = false
  if (devolverFoco) raiz.value?.querySelector('.usuario__botao')?.focus()
}

function aoTocarFora(evento) {
  if (aberto.value && raiz.value && !raiz.value.contains(evento.target)) fechar()
}

onMounted(() => document.addEventListener('pointerdown', aoTocarFora))
onBeforeUnmount(() => document.removeEventListener('pointerdown', aoTocarFora))
watch(() => route.fullPath, () => fechar())
</script>

<template>
  <div ref="raiz" class="usuario" @keydown.esc="fechar(true)">
    <button
      class="usuario__botao"
      type="button"
      :aria-expanded="aberto"
      :aria-controls="id"
      @click="alternar"
    >
      <span class="usuario__avatar" aria-hidden="true">{{ iniciais }}</span>
      <span class="usuario__quem">
        <span class="usuario__nome">{{ auth.usuario?.nome }}</span>
        <span class="usuario__perfil">{{ auth.usuario?.perfil_rotulo }}</span>
      </span>
      <IconeNavegacao class="usuario__seta" nome="seta-baixo" />
      <span class="apenas-leitor">, menu da conta</span>
    </button>

    <div v-show="aberto" :id="id" ref="painel" class="usuario__painel">
      <ul class="usuario__lista">
        <li v-for="item in props.itens" :key="item.rota">
          <RouterLink class="usuario__item" :to="{ name: item.rota }">{{ item.rotulo }}</RouterLink>
        </li>
      </ul>
      <button class="usuario__item usuario__sair" type="button" @click="emit('sair')">Sair</button>
    </div>
  </div>
</template>

<style scoped>
.usuario {
  position: relative;
}

.usuario__botao {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
  min-height: var(--alvo);
  padding: 0 var(--espaco-2) 0 var(--espaco-1);
  border: none;
  border-radius: var(--raio-sm);
  background: transparent;
  color: var(--cinza-900);
  font: inherit;
  text-align: left;
  cursor: pointer;
}

.usuario__botao:hover,
.usuario__botao[aria-expanded='true'] {
  background: var(--cinza-100);
}

.usuario__avatar {
  display: inline-grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: var(--verde-100);
  color: var(--verde-900);
  font-size: var(--tipo-meta);
  font-weight: 700;
}

.usuario__quem {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.usuario__nome {
  font-size: var(--tipo-compacto);
  font-weight: 600;
}

.usuario__perfil {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.usuario__seta {
  color: var(--cinza-500);
}

.usuario__painel {
  position: absolute;
  top: calc(100% + var(--espaco-1));
  right: 0;
  z-index: 40;
  display: grid;
  min-width: 220px;
  padding: var(--espaco-2);
  background: var(--branco);
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  box-shadow: var(--sombra-md);
}

.usuario__lista {
  display: grid;
  margin: 0;
  padding: 0 0 var(--espaco-2);
  list-style: none;
  border-bottom: 1px solid var(--cinza-100);
}

.usuario__item {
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

.usuario__item:hover {
  background: var(--verde-100);
  color: var(--verde-900);
}

.usuario__item.router-link-active {
  font-weight: 700;
}

.usuario__sair {
  width: 100%;
  margin-top: var(--espaco-2);
}
</style>
