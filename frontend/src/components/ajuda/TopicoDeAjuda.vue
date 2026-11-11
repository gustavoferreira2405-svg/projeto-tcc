<script setup>
import { computed, useId } from 'vue'
import { useRouter } from 'vue-router'

import { trechoDoTopico } from '@/ajuda/busca'
import NiveisDeAcesso from '@/components/ajuda/NiveisDeAcesso.vue'
import TextoDeAjuda from '@/components/ajuda/TextoDeAjuda.vue'
import { trechosDestacados } from '@/composables/useBusca'
import { podeAbrir } from '@/router'

const props = defineProps({
  topico: { type: Object, required: true },
  aberto: { type: Boolean, default: false },
  visiveis: { type: Map, required: true },
  termo: { type: String, default: '' },
})

defineEmits(['alternar'])

const router = useRouter()
const id = useId()

const ligados = (ids) => (ids ?? []).map((idDoTopico) => props.visiveis.get(idDoTopico)).filter(Boolean)

const seNaoDerCerto = computed(() => ligados(props.topico.seNaoDerCerto))
const relacionados = computed(() => ligados(props.topico.relacionados))
const resposta = computed(() => [].concat(props.topico.resposta ?? []))
const titulo = computed(() => trechosDestacados(props.topico.titulo, props.termo))
const trecho = computed(() => trechosDestacados(trechoDoTopico(props.topico, props.termo), props.termo))

const tela = computed(() => {
  if (!props.topico.tela) return null
  const destino = { name: props.topico.tela }
  return podeAbrir(destino) ? { destino, titulo: router.resolve(destino).meta.titulo } : null
})
</script>

<template>
  <div :id="`topico-${topico.id}`" class="topico">
    <h3 class="topico__titulo">
      <button
        class="topico__botao"
        type="button"
        :aria-expanded="aberto"
        :aria-controls="id"
        :aria-describedby="trecho.length && !aberto ? `${id}-trecho` : undefined"
        @click="$emit('alternar')"
      >
        <svg class="topico__seta" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
          <path d="M6 3.5 10.5 8 6 12.5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <span>
          <template v-for="(parte, indice) in titulo" :key="indice">
            <mark v-if="parte.destaque">{{ parte.texto }}</mark>
            <template v-else>{{ parte.texto }}</template>
          </template>
        </span>
      </button>
    </h3>
    <p v-if="trecho.length && !aberto" :id="`${id}-trecho`" class="topico__trecho">
      <template v-for="(parte, indice) in trecho" :key="indice">
        <mark v-if="parte.destaque">{{ parte.texto }}</mark>
        <template v-else>{{ parte.texto }}</template>
      </template>
    </p>
    <div v-show="aberto" :id="id" class="topico__corpo">
      <p v-for="(paragrafo, indice) in topico.paragrafos ?? []" :key="`paragrafo-${indice}`">
        <TextoDeAjuda :texto="paragrafo" :termo="termo" />
      </p>
      <NiveisDeAcesso v-if="topico.especial === 'niveis'" />
      <p v-if="topico.objetivo"><TextoDeAjuda :texto="topico.objetivo" :termo="termo" /></p>
      <ol v-if="topico.passos?.length" class="topico__passos">
        <li v-for="(passo, indice) in topico.passos" :key="`passo-${indice}`"><TextoDeAjuda :texto="passo" :termo="termo" /></li>
      </ol>
      <p v-for="(paragrafo, indice) in resposta" :key="`resposta-${indice}`">
        <TextoDeAjuda :texto="paragrafo" :termo="termo" />
      </p>
      <p v-if="topico.definicao"><TextoDeAjuda :texto="topico.definicao" :termo="termo" /></p>
      <RouterLink v-if="tela" class="botao botao--secundario topico__abrir" :to="tela.destino">
        Abrir a tela {{ tela.titulo }}
      </RouterLink>
      <div v-if="seNaoDerCerto.length" class="topico__ligacoes">
        <h4>Se não der certo</h4>
        <ul>
          <li v-for="ligado in seNaoDerCerto" :key="ligado.id">
            <RouterLink :to="{ name: 'ajuda', params: { topico: ligado.id } }">{{ ligado.titulo }}</RouterLink>
          </li>
        </ul>
      </div>
      <div v-if="relacionados.length" class="topico__ligacoes">
        <h4>Relacionados</h4>
        <ul>
          <li v-for="ligado in relacionados" :key="ligado.id">
            <RouterLink :to="{ name: 'ajuda', params: { topico: ligado.id } }">{{ ligado.titulo }}</RouterLink>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<style scoped>
.topico {
  scroll-margin-top: calc(var(--altura-topo, 60px) + var(--espaco-4));
}

.topico__titulo {
  font-size: var(--tipo-corpo);
}

.topico__botao {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
  width: 100%;
  min-height: var(--altura-linha);
  padding: var(--espaco-2);
  background: transparent;
  border: none;
  border-radius: var(--raio-sm);
  font: inherit;
  font-weight: 650;
  line-height: 1.35;
  color: var(--cinza-900);
  text-align: left;
  cursor: pointer;
}

.topico__botao:hover {
  background: var(--cinza-50);
}

.topico__seta {
  flex: none;
  color: var(--verde-700);
  transition: transform 0.15s ease-out;
}

.topico__botao[aria-expanded='true'] .topico__seta {
  transform: rotate(90deg);
}

.topico :deep(mark) {
  padding: 0;
  background: transparent;
  color: inherit;
  font-weight: 750;
  text-decoration: underline;
  text-decoration-color: var(--verde-500);
  text-decoration-thickness: 2px;
  text-underline-offset: 0.15em;
}

.topico__trecho {
  max-width: 68ch;
  margin: 0;
  padding: 0 var(--espaco-2) var(--espaco-3) calc(var(--espaco-2) * 2 + 16px);
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
}

.topico__corpo {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--espaco-3);
  max-width: 68ch;
  padding: 0 var(--espaco-2) var(--espaco-5) calc(var(--espaco-2) * 2 + 16px);
}

.topico__passos {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-2);
  margin: 0;
  padding-left: 1.4rem;
}

.topico__passos li {
  padding-left: var(--espaco-1);
}

.topico__passos li::marker {
  font-weight: 700;
  font-variant-numeric: tabular-nums;
}

.topico__ligacoes {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
}

.topico__ligacoes h4 {
  font-size: var(--tipo-rotulo);
  font-weight: 650;
  color: var(--cinza-700);
}

.topico__ligacoes ul {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
  margin: 0;
  padding: 0;
  list-style: none;
}

.topico__ligacoes a {
  display: inline-flex;
  align-items: center;
  min-height: 24px;
  font-weight: 600;
}

@media (max-width: 860px) {
  .topico__corpo,
  .topico__trecho {
    padding-left: var(--espaco-2);
  }

  .topico__abrir {
    width: 100%;
  }

  .topico__ligacoes a {
    min-height: var(--alvo);
  }
}

@media (prefers-reduced-motion: reduce) {
  .topico__seta {
    transition: none;
  }
}
</style>
