<script setup>
import { computed, nextTick, onMounted, reactive, watch } from 'vue'
import { useRoute } from 'vue-router'

import { partesVisiveis } from '@/ajuda'
import TopicoDeAjuda from '@/components/ajuda/TopicoDeAjuda.vue'
import { plural } from '@/composables/useFormatacao'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()

const partes = computed(() => partesVisiveis(auth.pode))

const visiveis = computed(
  () => new Map(partes.value.flatMap((parte) => parte.topicos).map((topico) => [topico.id, topico])),
)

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

async function mostrarTopico(id) {
  if (!visiveis.value.has(id)) return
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
    if (id) mostrarTopico(String(id))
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
    </header>

    <div class="central__corpo">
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
