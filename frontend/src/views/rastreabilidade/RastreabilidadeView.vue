<script setup>
import { onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { mensagemDeErro } from '@/api/http'
import { rastreabilidadeApi } from '@/api/rastreabilidade'
import CadeiaMontante from '@/components/rastreabilidade/CadeiaMontante.vue'
import ListaJusante from '@/components/rastreabilidade/ListaJusante.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useCadastrosStore } from '@/stores/cadastros'

const route = useRoute()
const router = useRouter()
const cadastros = useCadastrosStore()

const modos = [
  { valor: 'montante', rotulo: 'Por lote de produção' },
  { valor: 'jusante', rotulo: 'Por lote de matéria-prima' },
  { valor: 'busca', rotulo: 'Busca livre' },
]

const modo = ref(route.query.modo ?? 'montante')

const carregando = ref(false)
const erro = ref('')

// ------------------------------------------------------------- Montante
const codigoLote = ref(route.query.codigo ?? '')
const percursoMontante = ref(null)

async function consultarMontante() {
  if (!codigoLote.value.trim()) return

  carregando.value = true
  erro.value = ''
  percursoMontante.value = null

  try {
    percursoMontante.value = await rastreabilidadeApi.montante(codigoLote.value.trim())
    sincronizarUrl()
  } catch (e) {
    erro.value =
      e.response?.status === 404
        ? `Nenhum lote encontrado com o código "${codigoLote.value.trim()}".`
        : mensagemDeErro(e, 'Não foi possível consultar a rastreabilidade.')
  } finally {
    carregando.value = false
  }
}

// -------------------------------------------------------------- Jusante
const jusante = reactive({
  materia_prima_id: route.query.materia_prima_id ?? '',
  lote_mp: route.query.lote_mp ?? '',
})
const percursoJusante = ref(null)

async function consultarJusante() {
  if (!jusante.materia_prima_id || !jusante.lote_mp.trim()) return

  carregando.value = true
  erro.value = ''
  percursoJusante.value = null

  try {
    percursoJusante.value = await rastreabilidadeApi.jusante(
      jusante.materia_prima_id,
      jusante.lote_mp.trim(),
    )
    sincronizarUrl()
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível consultar os lotes atingidos.')
  } finally {
    carregando.value = false
  }
}

/** Ponte do montante para o jusante: expandir o alcance de um recall. */
function verJusante({ materiaPrimaId, loteMp }) {
  modo.value = 'jusante'
  jusante.materia_prima_id = materiaPrimaId
  jusante.lote_mp = loteMp
  consultarJusante()
}

// ---------------------------------------------------------------- Busca
const filtrosBusca = reactive({
  lote_mp: '',
  procedencia: '',
  fornecedor_id: '',
  materia_prima_id: '',
  data_inicio: '',
  data_fim: '',
  pagina: 1,
})
const resultadosBusca = ref([])
const paginacaoBusca = ref({ ultimaPagina: 1, total: 0 })

const colunasBusca = [
  { chave: 'lote', rotulo: 'Lote de produção' },
  { chave: 'materia_prima', rotulo: 'Matéria-prima' },
  { chave: 'lote_mp', rotulo: 'Lote de origem' },
  { chave: 'procedencia', rotulo: 'Procedência' },
  { chave: 'fornecedor', rotulo: 'Fornecedor' },
  { chave: 'quantidade_utilizada', rotulo: 'Quantidade', alinhamento: 'direita' },
]

async function consultarBusca() {
  carregando.value = true
  erro.value = ''

  try {
    const resposta = await rastreabilidadeApi.busca({
      lote_mp: filtrosBusca.lote_mp || undefined,
      procedencia: filtrosBusca.procedencia || undefined,
      fornecedor_id: filtrosBusca.fornecedor_id || undefined,
      materia_prima_id: filtrosBusca.materia_prima_id || undefined,
      data_inicio: filtrosBusca.data_inicio || undefined,
      data_fim: filtrosBusca.data_fim || undefined,
      page: filtrosBusca.pagina,
    })
    resultadosBusca.value = resposta.data
    paginacaoBusca.value = {
      ultimaPagina: resposta.meta.last_page,
      total: resposta.meta.total,
    }
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível buscar.')
    resultadosBusca.value = []
  } finally {
    carregando.value = false
  }
}

let debounce
watch(
  () => [
    filtrosBusca.lote_mp,
    filtrosBusca.procedencia,
    filtrosBusca.fornecedor_id,
    filtrosBusca.materia_prima_id,
    filtrosBusca.data_inicio,
    filtrosBusca.data_fim,
  ],
  () => {
    if (modo.value !== 'busca') return
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filtrosBusca.pagina = 1
      consultarBusca()
    }, 350)
  },
)

watch(
  () => filtrosBusca.pagina,
  () => modo.value === 'busca' && consultarBusca(),
)

/** Da busca para o jusante: a linha encontrada vira o ponto de partida. */
function rastrearLinha(linha) {
  verJusante({ materiaPrimaId: linha.materia_prima.id, loteMp: linha.lote_mp })
}

/**
 * Espelha na URL só os parâmetros do modo atual, para que a consulta possa ser
 * copiada e enviada a outra pessoa. Carregar os parâmetros dos outros modos
 * deixaria a URL com sobras confusas de uma consulta anterior.
 */
function sincronizarUrl() {
  const query = { modo: modo.value }

  if (modo.value === 'montante' && codigoLote.value) {
    query.codigo = codigoLote.value.trim()
  }
  if (modo.value === 'jusante' && jusante.materia_prima_id) {
    query.materia_prima_id = String(jusante.materia_prima_id)
    query.lote_mp = jusante.lote_mp
  }

  router.replace({ query })
}

watch(modo, (novo) => {
  erro.value = ''
  sincronizarUrl()
  if (novo === 'busca' && !resultadosBusca.value.length) consultarBusca()
})

onMounted(async () => {
  await cadastros.carregar()
  if (modo.value === 'montante' && codigoLote.value) consultarMontante()
  if (modo.value === 'jusante' && jusante.materia_prima_id) consultarJusante()
  if (modo.value === 'busca') consultarBusca()
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Rastreabilidade</h1>
      <p class="texto-secundario">
        Reconstitui o percurso do produto nos dois sentidos, ancorado no número do lote. Nada aqui
        é lançado: tudo já foi registrado junto com o lote de produção.
      </p>
    </header>

    <!-- Seletor de sentido -->
    <div class="modos" role="tablist" aria-label="Sentido da consulta">
      <button
        v-for="opcao in modos"
        :key="opcao.valor"
        class="modos__botao"
        :class="{ 'modos__botao--ativo': modo === opcao.valor }"
        type="button"
        role="tab"
        :aria-selected="modo === opcao.valor"
        @click="modo = opcao.valor"
      >
        {{ opcao.rotulo }}
      </button>
    </div>

    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <!-- ============================================== MONTANTE -->
        <template v-if="modo === 'montante'">
          <div class="pilha">
            <h2>De onde veio este lote?</h2>
            <p class="texto-secundario">
              Informe o código impresso na embalagem para ver a matéria-prima, o lote de origem, a
              procedência e o fornecedor.
            </p>
          </div>

          <form class="consulta" @submit.prevent="consultarMontante">
            <CampoTexto
              v-model="codigoLote"
              rotulo="Código do lote de produção"
              :limite-caracteres="LIMITES.BUSCA"
              ajuda="Exemplo: PMA-20260826-001"
            />
            <button class="botao botao--primario" type="submit" :disabled="carregando">
              {{ carregando ? 'Consultando…' : 'Rastrear' }}
            </button>
          </form>
        </template>

        <!-- =============================================== JUSANTE -->
        <template v-else-if="modo === 'jusante'">
          <div class="pilha">
            <h2>Para onde foi esta matéria-prima?</h2>
            <p class="texto-secundario">
              Informe a matéria-prima e o lote que veio do fornecedor para ver todos os lotes de
              produção atingidos. É a consulta de recall.
            </p>
          </div>

          <form class="consulta consulta--jusante" @submit.prevent="consultarJusante">
            <CampoSelecao
              v-model="jusante.materia_prima_id"
              rotulo="Matéria-prima"
              placeholder="Selecione"
              :opcoes="cadastros.materiasPrimasParaSelecao"
            />
            <CampoTexto
              v-model="jusante.lote_mp"
              rotulo="Lote da matéria-prima"
              :limite-caracteres="LIMITES.NUMERO_LOTE"
              ajuda="Número que veio na nota ou na embalagem do fornecedor"
            />
            <button class="botao botao--primario" type="submit" :disabled="carregando">
              {{ carregando ? 'Consultando…' : 'Rastrear' }}
            </button>
          </form>
        </template>

        <!-- ================================================= BUSCA -->
        <template v-else>
          <div class="pilha">
            <h2>Não sabe por onde começar?</h2>
            <p class="texto-secundario">
              Busque por qualquer pedaço da informação. Cada resultado leva ao rastreamento
              completo.
            </p>
          </div>

          <div class="filtros">
            <CampoTexto
              v-model="filtrosBusca.lote_mp"
              rotulo="Lote de origem"
              tipo="search"
              :limite-caracteres="LIMITES.NUMERO_LOTE"
            />
            <CampoTexto
              v-model="filtrosBusca.procedencia"
              rotulo="Procedência"
              tipo="search"
              :limite-caracteres="LIMITES.PROCEDENCIA"
            />
            <CampoSelecao
              v-model="filtrosBusca.materia_prima_id"
              rotulo="Matéria-prima"
              placeholder="Todas"
              :opcoes="cadastros.materiasPrimasParaSelecao"
            />
            <CampoSelecao
              v-model="filtrosBusca.fornecedor_id"
              rotulo="Fornecedor"
              placeholder="Todos"
              :opcoes="cadastros.fornecedoresParaSelecao"
            />
            <CampoTexto
              v-model="filtrosBusca.data_inicio"
              rotulo="De"
              tipo="date"
              :minimo="LIMITES.DATA_MINIMA"
              :maximo="LIMITES.HOJE"
            />
            <CampoTexto
              v-model="filtrosBusca.data_fim"
              rotulo="Até"
              tipo="date"
              :minimo="filtrosBusca.data_inicio || LIMITES.DATA_MINIMA"
              :maximo="LIMITES.HOJE"
            />
          </div>
        </template>

        <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
      </div>
    </div>

    <!-- ========================================== Resultados -->
    <div v-if="modo === 'montante' && percursoMontante" class="cartao">
      <div class="cartao__corpo">
        <CadeiaMontante :percurso="percursoMontante" @ver-jusante="verJusante" />
      </div>
    </div>

    <div v-else-if="modo === 'jusante' && percursoJusante" class="cartao">
      <div class="cartao__corpo">
        <ListaJusante :percurso="percursoJusante" />
      </div>
    </div>

    <div v-else-if="modo === 'busca'" class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <TabelaCadastro
          :colunas="colunasBusca"
          :linhas="resultadosBusca"
          :carregando="carregando"
          tem-acoes
          mensagem-vazia="Nenhuma linha de consumo encontrada para estes filtros."
        >
          <template #celula-lote="{ linha }">
            <RouterLink
              class="codigo"
              :to="{ name: 'lotes.detalhe', params: { id: linha.lote.id } }"
            >
              {{ linha.lote.codigo_lote }}
            </RouterLink>
            <span class="texto-secundario"> · {{ formatarData(linha.lote.data_fabricacao) }}</span>
          </template>

          <template #celula-materia_prima="{ linha }">
            {{ linha.materia_prima?.nome ?? '—' }}
          </template>

          <template #celula-lote_mp="{ linha }">
            <span class="numero">{{ linha.lote_mp }}</span>
          </template>

          <template #celula-fornecedor="{ linha }">
            {{ linha.fornecedor?.nome ?? '—' }}
          </template>

          <template #celula-quantidade_utilizada="{ linha }">
            <span class="numero">
              {{ formatarQuantidade(linha.quantidade_utilizada, linha.materia_prima?.unidade_medida) }}
            </span>
          </template>

          <template #acoes="{ linha }">
            <button class="botao-link" type="button" @click="rastrearLinha(linha)">
              Rastrear origem
            </button>
          </template>
        </TabelaCadastro>

        <PaginacaoSimples
          v-model="filtrosBusca.pagina"
          :ultima-pagina="paginacaoBusca.ultimaPagina"
          :total="paginacaoBusca.total"
        />
      </div>
    </div>
  </section>
</template>

<style scoped>
.modos {
  display: flex;
  gap: 0.35rem;
  border-bottom: 1px solid var(--cinza-300);
  overflow-x: auto;
}

.modos__botao {
  min-height: var(--alvo);
  padding: 0 1rem;
  background: transparent;
  border: none;
  border-bottom: 3px solid transparent;
  font: inherit;
  font-weight: 600;
  color: var(--cinza-500);
  cursor: pointer;
  white-space: nowrap;
}

.modos__botao:hover {
  color: var(--cinza-900);
}

.modos__botao--ativo {
  color: var(--verde-900);
  border-bottom-color: var(--verde-700);
}

.consulta {
  display: grid;
  grid-template-columns: minmax(0, 380px) auto;
  gap: 1rem;
  align-items: start;
}

.consulta--jusante {
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
}

.consulta .botao {
  margin-top: 1.55rem;
}

.filtros {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.codigo {
  font-family: var(--fonte-num);
  font-weight: 700;
  text-decoration: none;
}

.codigo:hover {
  text-decoration: underline;
}

@media (max-width: 700px) {
  .consulta,
  .consulta--jusante {
    grid-template-columns: 1fr;
  }

  .consulta .botao {
    margin-top: 0;
    width: 100%;
  }
}
</style>
