<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { useRoute } from 'vue-router'

import IconeNavegacao from '@/components/ui/IconeNavegacao.vue'

const props = defineProps({
  variante: { type: String, default: 'menu' },
})

const route = useRoute()
const id = useId()
const raiz = ref(null)
const painel = ref(null)
const aberto = ref(false)
const posicao = ref({})

const opcoes = [
  {
    ordem: 1,
    rotulo: 'Recebimento',
    descricao: 'Matéria-prima que chegou',
    destino: { name: 'recebimentos', query: { novo: '1' } },
  },
  {
    ordem: 2,
    rotulo: 'Lote de produção',
    descricao: 'O que foi produzido e com o quê',
    destino: { name: 'lotes.novo' },
  },
  {
    ordem: 3,
    rotulo: 'Expedição',
    descricao: 'Produto que saiu para o cliente',
    destino: { name: 'expedicoes.nova' },
  },
]

function posicionar() {
  const caixa = raiz.value?.getBoundingClientRect()
  if (!caixa) return
  posicao.value = { '--lancar-topo': `${caixa.bottom}px`, '--lancar-esquerda': `${caixa.left}px` }
}

function acompanhar(ligar) {
  const metodo = ligar ? 'addEventListener' : 'removeEventListener'
  window[metodo]('scroll', posicionar, true)
  window[metodo]('resize', posicionar)
}

async function alternar() {
  aberto.value = !aberto.value
  if (!aberto.value) return
  await nextTick()
  painel.value?.querySelector('a')?.focus()
}

function fechar(devolverFoco = false) {
  if (!aberto.value) return
  aberto.value = false
  if (devolverFoco) raiz.value?.querySelector('.lancar__botao')?.focus()
}

function aoTocarFora(evento) {
  if (aberto.value && raiz.value && !raiz.value.contains(evento.target)) fechar()
}

onMounted(() => document.addEventListener('pointerdown', aoTocarFora))
onBeforeUnmount(() => {
  document.removeEventListener('pointerdown', aoTocarFora)
  acompanhar(false)
})
watch(() => route.fullPath, () => fechar())
watch(aberto, (ligar) => {
  if (props.variante !== 'menu') return
  if (ligar) posicionar()
  acompanhar(ligar)
})
</script>

<template>
  <div ref="raiz" class="lancar" :class="`lancar--${variante}`" @keydown.esc="fechar(true)">
    <button
      class="lancar__botao"
      type="button"
      :aria-expanded="aberto"
      :aria-controls="id"
      @click="alternar"
    >
      <span class="lancar__icone"><IconeNavegacao nome="lancar" /></span>
      <span class="lancar__rotulo">Lançar</span>
    </button>

    <div v-if="aberto && variante === 'barra'" class="lancar__veu" aria-hidden="true" @click="fechar()" />

    <div v-show="aberto" :id="id" ref="painel" class="lancar__painel" :style="posicao">
      <p class="lancar__titulo">O que você vai registrar?</p>
      <ol class="lancar__lista">
        <li v-for="opcao in opcoes" :key="opcao.ordem">
          <RouterLink class="lancar__opcao" :to="opcao.destino" @click="fechar()">
            <span class="lancar__ordem" aria-hidden="true">{{ opcao.ordem }}</span>
            <span class="lancar__textos">
              <span class="lancar__nome">{{ opcao.rotulo }}</span>
              <span class="lancar__descricao">{{ opcao.descricao }}</span>
            </span>
          </RouterLink>
        </li>
      </ol>
      <button v-if="variante === 'barra'" class="botao botao--secundario botao--bloco" type="button" @click="fechar(true)">
        Fechar
      </button>
    </div>
  </div>
</template>

<style scoped>
.lancar {
  position: relative;
}

.lancar__botao {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: var(--espaco-2);
  width: 100%;
  min-height: var(--alvo);
  border: none;
  border-radius: var(--raio-sm);
  background: var(--branco);
  color: var(--casco);
  font: inherit;
  font-weight: 700;
  cursor: pointer;
}

.lancar--menu .lancar__botao:hover {
  background: var(--verde-100);
}

.lancar__icone {
  display: inline-grid;
  place-items: center;
}

.lancar__painel {
  position: fixed;
  top: calc(var(--lancar-topo) + var(--espaco-2));
  left: var(--lancar-esquerda);
  z-index: 40;
  display: grid;
  gap: var(--espaco-3);
  width: 300px;
  padding: var(--espaco-4);
  background: var(--branco);
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  box-shadow: var(--sombra-md);
  color: var(--cinza-900);
}

.lancar__titulo {
  font-size: var(--tipo-subtitulo);
  font-stretch: var(--largura-titulo);
  font-weight: 720;
  line-height: 1.2;
}

.lancar__lista {
  display: grid;
  gap: var(--espaco-2);
  margin: 0;
  padding: 0;
  list-style: none;
}

.lancar__opcao {
  display: grid;
  grid-template-columns: 36px 1fr;
  align-items: center;
  gap: var(--espaco-3);
  min-height: 60px;
  padding: var(--espaco-2) var(--espaco-3);
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  color: inherit;
  text-decoration: none;
}

.lancar__opcao:hover {
  border-color: var(--verde-700);
  background: var(--verde-100);
}

.lancar__opcao:focus-visible {
  outline-color: var(--verde-500);
}

.lancar__ordem {
  display: grid;
  place-items: center;
  width: 36px;
  height: 36px;
  border: 1.5px solid var(--cinza-900);
  border-radius: 50%;
  font-stretch: var(--largura-titulo);
  font-weight: 700;
}

.lancar__textos {
  display: grid;
  line-height: 1.3;
}

.lancar__nome {
  font-weight: 700;
}

.lancar__descricao {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.lancar--barra .lancar__botao {
  flex-direction: column;
  gap: 2px;
  min-height: 56px;
  background: transparent;
  color: var(--cinza-700);
  font-size: var(--tipo-mini);
  font-weight: 600;
}

.lancar--barra .lancar__icone {
  width: 36px;
  height: 30px;
  border-radius: var(--raio-sm);
  background: var(--verde-700);
  color: var(--branco);
}

.lancar--barra .lancar__botao[aria-expanded='true'] .lancar__icone {
  background: var(--casco);
}

.lancar__veu {
  position: fixed;
  inset: 0;
  z-index: 39;
  background: var(--veu);
}

.lancar--barra .lancar__painel {
  position: fixed;
  top: auto;
  right: 0;
  bottom: 0;
  left: 0;
  width: auto;
  padding: var(--espaco-5) var(--espaco-4) calc(var(--espaco-5) + env(safe-area-inset-bottom));
  border: none;
  border-radius: var(--raio) var(--raio) 0 0;
}

.lancar--barra .lancar__titulo {
  font-size: var(--tipo-secao);
}
</style>
