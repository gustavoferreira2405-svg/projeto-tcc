<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

import { partesVisiveis } from '@/ajuda'
import { buscarTopicos, SUGESTOES_DE_BUSCA } from '@/ajuda/busca'
import TopicoDeAjuda from '@/components/ajuda/TopicoDeAjuda.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import { palavrasDaBusca } from '@/composables/useBusca'
import { plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'

const ESPERA_DO_ANUNCIO_MS = 300

const auth = useAuthStore()
const route = useRoute()

const busca = ref('')
const anuncio = ref({ texto: '', paraLeitor: '' })
const caixaDeBusca = ref(null)
let espera = null

const todasAsPartes = computed(() => partesVisiveis(auth.pode))
const buscando = computed(() => palavrasDaBusca(busca.value).length > 0)

const partes = computed(() => {
  if (!buscando.value) return todasAsPartes.value
  return todasAsPartes.value
    .map((parte) => ({ ...parte, topicos: buscarTopicos(parte.topicos, busca.value) }))
    .filter((parte) => parte.topicos.length > 0)
})

const encontrados = computed(() => partes.value.reduce((total, parte) => total + parte.topicos.length, 0))

const visiveis = computed(
  () => new Map(todasAsPartes.value.flatMap((parte) => parte.topicos).map((topico) => [topico.id, topico])),
)

const sugestoes = SUGESTOES_DE_BUSCA.map((palavra) => `"${palavra}"`)
const listaDeSugestoes = `${sugestoes.slice(0, -1).join(', ')} ou ${sugestoes.at(-1)}`

function textoDoAnuncio() {
  if (!buscando.value) return { texto: '', paraLeitor: '' }
  const procurado = busca.value.trim()
  if (encontrados.value) {
    return {
      texto: `${plural(encontrados.value, 'tópico encontrado', 'tópicos encontrados')} para "${procurado}".`,
      paraLeitor: '',
    }
  }
  return {
    texto: `Nenhum tópico encontrado para "${procurado}".`,
    paraLeitor: `Tente outra palavra, como ${listaDeSugestoes}.`,
  }
}

watch([busca, encontrados], () => {
  clearTimeout(espera)
  espera = setTimeout(() => {
    anuncio.value = textoDoAnuncio()
  }, ESPERA_DO_ANUNCIO_MS)
})

onBeforeUnmount(() => clearTimeout(espera))

function focarBusca() {
  caixaDeBusca.value?.querySelector('input')?.focus()
}

function usarSugestao(palavra) {
  busca.value = palavra
  focarBusca()
}

function limparBusca() {
  busca.value = ''
  focarBusca()
}

const abertos = reactive(new Set())

function alternar(id) {
  if (abertos.has(id)) abertos.delete(id)
  else abertos.add(id)
}

function rolagem() {
  return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
}

function levarAte(elemento, alvoDoFoco) {
  elemento?.scrollIntoView({ behavior: rolagem(), block: 'start' })
  alvoDoFoco?.focus({ preventScroll: true })
}

const topicoDesconhecido = computed(() => {
  const id = route.params.topico ? String(route.params.topico) : ''
  return id !== '' && !visiveis.value.has(id)
})

async function mostrarTopico(id) {
  if (!visiveis.value.has(id)) {
    window.scrollTo({ top: 0 })
    return
  }
  abertos.add(id)
  await nextTick()
  const bloco = document.getElementById(`topico-${id}`)
  levarAte(bloco, bloco?.querySelector('.topico__botao'))
}

function irParaParte(parte) {
  const secao = document.getElementById(`parte-${parte.id}`)
  levarAte(secao, secao?.querySelector('h2'))
}

onMounted(() => {
  if (route.params.topico) mostrarTopico(String(route.params.topico))
})

watch(
  () => route.params.topico,
  (id) => {
    if (!id) return
    busca.value = ''
    mostrarTopico(String(id))
  },
)
</script>

<template>
  <section class="central">
    <header class="central__cabecalho">
      <h1>Central de ajuda</h1>
      <p class="texto-secundario">
        Como fazer cada tarefa, respostas para as dúvidas mais comuns e o que quer dizer cada termo do sistema.
      </p>
      <div ref="caixaDeBusca" class="central__busca" role="search">
        <CampoTexto v-model="busca" rotulo="Buscar na central de ajuda" tipo="search" :limite-caracteres="LIMITES.BUSCA" />
        <p class="central__anuncio texto-secundario" role="status" aria-live="polite">
          {{ anuncio.texto }} <span v-if="anuncio.paraLeitor" class="apenas-leitor">{{ anuncio.paraLeitor }}</span>
        </p>
      </div>
    </header>

    <p v-if="topicoDesconhecido && !buscando" class="alerta alerta--info central__aviso" role="status">
      O tópico do link não está na sua central de ajuda. Procure o assunto na busca.
    </p>

    <div v-if="buscando && !encontrados" class="central__vazio">
      <p id="central-sugestoes">Tente uma destas palavras:</p>
      <ul class="central__sugestoes" aria-labelledby="central-sugestoes">
        <li v-for="palavra in SUGESTOES_DE_BUSCA" :key="palavra">
          <button class="botao botao--secundario" type="button" @click="usarSugestao(palavra)">{{ palavra }}</button>
        </li>
      </ul>
      <button class="botao-link" type="button" @click="limparBusca">Limpar a busca</button>
    </div>

    <div v-else class="central__corpo">
      <nav class="indice" aria-label="Partes da central de ajuda">
        <ul class="indice__lista">
          <li v-for="parte in partes" :key="parte.id">
            <a
              class="indice__item"
              :href="`#parte-${parte.id}`"
              :aria-label="`${parte.titulo}, ${plural(parte.topicos.length, 'tópico', 'tópicos')}`"
              @click.prevent="irParaParte(parte)"
            >
              <span>{{ parte.titulo }}</span>
              <span class="indice__total numero" aria-hidden="true">{{ parte.topicos.length }}</span>
            </a>
          </li>
        </ul>
      </nav>

      <div class="central__partes">
        <section
          v-for="parte in partes"
          :id="`parte-${parte.id}`"
          :key="parte.id"
          class="parte"
          :aria-labelledby="`titulo-${parte.id}`"
        >
          <div class="parte__cab">
            <h2 :id="`titulo-${parte.id}`" tabindex="-1">{{ parte.titulo }}</h2>
            <p class="texto-secundario">{{ parte.descricao }}</p>
          </div>
          <ul class="parte__topicos">
            <li v-for="topico in parte.topicos" :key="topico.id">
              <TopicoDeAjuda
                :topico="topico"
                :aberto="abertos.has(topico.id)"
                :visiveis="visiveis"
                :termo="buscando ? busca : ''"
                @alternar="alternar(topico.id)"
              />
            </li>
          </ul>
        </section>
      </div>
    </div>
  </section>
</template>

<style scoped>
.central {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-6);
}

.central__cabecalho {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-2);
  max-width: 68ch;
}

.central__busca {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
  margin-top: var(--espaco-3);
}

.central__anuncio {
  min-height: 1.5em;
}

.central__aviso {
  max-width: 68ch;
}

.central__vazio {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: var(--espaco-3);
  max-width: 68ch;
}

.central__sugestoes {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-2);
  margin: 0;
  padding: 0;
  list-style: none;
}

.central__vazio .botao-link {
  margin-left: 0;
  padding-left: 0;
}

.central__corpo {
  display: grid;
  grid-template-columns: 14rem minmax(0, 72ch);
  gap: var(--espaco-7);
  align-items: start;
}

.indice {
  position: sticky;
  top: calc(var(--altura-topo, 60px) + var(--espaco-5));
}

.indice__lista {
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin: 0;
  padding: var(--espaco-3) 0 0;
  border-top: var(--traco-secao);
  list-style: none;
}

.indice__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--espaco-3);
  min-height: 40px;
  padding: 0 var(--espaco-3);
  border-radius: var(--raio-sm);
  color: var(--cinza-900);
  font-size: var(--tipo-compacto);
  font-weight: 600;
  text-decoration: none;
}

.indice__item:hover {
  background: var(--verde-100);
  color: var(--verde-900);
}

.indice__total {
  color: var(--cinza-500);
}

.central__partes {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-7);
  min-width: 0;
}

.parte {
  scroll-margin-top: calc(var(--altura-topo, 60px) + var(--espaco-4));
}

.parte__cab {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
  padding-top: var(--espaco-3);
  border-top: var(--traco-secao);
}

.parte__cab h2:focus-visible {
  outline-offset: 4px;
}

.parte__topicos {
  margin: var(--espaco-3) 0 0;
  padding: 0;
  list-style: none;
}

.parte__topicos > li {
  border-bottom: 1px solid var(--cinza-100);
}

@media (max-width: 1100px) {
  .central__corpo {
    grid-template-columns: minmax(0, 72ch);
    gap: var(--espaco-6);
  }

  .indice {
    position: static;
  }

  .indice__lista {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: var(--espaco-2);
    padding: 0;
    border-top: none;
  }

  .indice__item {
    min-height: var(--alvo);
    border: 1px solid var(--cinza-300);
  }
}

@media (max-width: 860px) {
  .central {
    gap: var(--espaco-5);
  }

  .central__corpo {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
