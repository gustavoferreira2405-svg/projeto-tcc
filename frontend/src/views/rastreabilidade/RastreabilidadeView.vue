<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { buscarClientes, buscarFornecedores, buscarLotes, buscarMateriasPrimas, buscarRecebimentos } from '@/api/busca'
import { mensagemDeErro } from '@/api/http'
import { rastreabilidadeApi } from '@/api/rastreabilidade'
import LerEtiqueta from '@/components/etiquetas/LerEtiqueta.vue'
import BotaoPdfDoLote from '@/components/rastreabilidade/BotaoPdfDoLote.vue'
import CadeiaMontante from '@/components/rastreabilidade/CadeiaMontante.vue'
import ListaCliente from '@/components/rastreabilidade/ListaCliente.vue'
import ListaJusante from '@/components/rastreabilidade/ListaJusante.vue'
import RelatorioDoPeriodo from '@/components/rastreabilidade/RelatorioDoPeriodo.vue'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import SeletorDeAbas from '@/components/ui/SeletorDeAbas.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'

const route = useRoute()
const router = useRouter()

const materiasPrimasDaConsulta = buscarMateriasPrimas()
const fornecedoresDaConsulta = buscarFornecedores()
const clientesDaConsulta = buscarClientes()

const peloCodigo = (buscar) => async (termo, opcoes) => {
  const resposta = await buscar(termo, opcoes)
  return { ...resposta, opcoes: resposta.opcoes.map((opcao) => ({ ...opcao, valor: opcao.codigo })) }
}

const lotesPeloCodigo = peloCodigo(buscarLotes())
const opcaoPeloCodigo = (codigo) => (codigo ? { valor: codigo, rotulo: codigo } : null)

const modos = [
  { valor: 'montante', rotulo: 'Por lote de produção' },
  { valor: 'jusante', rotulo: 'Recall por matéria-prima' },
  { valor: 'cliente', rotulo: 'Por cliente' },
  { valor: 'busca', rotulo: 'Busca livre' },
  { valor: 'periodo', rotulo: 'Relatório do período' },
]

const modo = ref(route.query.modo ?? 'montante')

const carregando = ref(false)
const erro = ref('')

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

const jusante = reactive({
  materia_prima_id: route.query.materia_prima_id ?? '',
  lote_mp: route.query.lote_mp ?? '',
})
const percursoJusante = ref(null)
const entregasPeloLoteDoFornecedor = async (termo, opcoes) => {
  const resposta = await buscarRecebimentos(() => ({ materia_prima_id: jusante.materia_prima_id }))(termo, opcoes)
  return { ...resposta, opcoes: resposta.opcoes.map((opcao) => ({ ...opcao, valor: opcao.dados.numero_lote })) }
}

function trocarMateriaPrimaDoRecall(valor) {
  if (String(valor) !== String(jusante.materia_prima_id)) jusante.lote_mp = ''
  jusante.materia_prima_id = valor
}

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

function verJusante({ materiaPrimaId, loteMp }) {
  modo.value = 'jusante'
  jusante.materia_prima_id = materiaPrimaId
  jusante.lote_mp = loteMp
  consultarJusante()
}

const clienteId = ref(route.query.cliente_id ? Number(route.query.cliente_id) : '')
const percursoCliente = ref(null)

async function consultarCliente() {
  if (!clienteId.value) return

  carregando.value = true
  erro.value = ''
  percursoCliente.value = null

  try {
    percursoCliente.value = await rastreabilidadeApi.cliente(clienteId.value)
    sincronizarUrl()
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível consultar os lotes deste cliente.')
  } finally {
    carregando.value = false
  }
}

function verCliente(id) {
  modo.value = 'cliente'
  clienteId.value = id
  consultarCliente()
}

function verLote(codigo) {
  modo.value = 'montante'
  codigoLote.value = codigo
  consultarMontante()
}

function abrirPelaEtiqueta({ tipo, registro }) {
  if (tipo === 'lote') {
    verLote(registro.codigo_lote)
  } else {
    verJusante({ materiaPrimaId: registro.materia_prima.id, loteMp: registro.numero_lote })
  }
}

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
const filtrosBuscaExtras = computed(
  () =>
    [
      filtrosBusca.procedencia,
      filtrosBusca.fornecedor_id,
      filtrosBusca.materia_prima_id,
      filtrosBusca.data_inicio,
      filtrosBusca.data_fim,
    ].filter(Boolean).length,
)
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

function rastrearLinha(linha) {
  verJusante({ materiaPrimaId: linha.materia_prima.id, loteMp: linha.lote_mp })
}

function sincronizarUrl() {
  const query = { modo: modo.value }

  if (modo.value === 'montante' && codigoLote.value) {
    query.codigo = codigoLote.value.trim()
  }
  if (modo.value === 'jusante' && jusante.materia_prima_id) {
    query.materia_prima_id = String(jusante.materia_prima_id)
    query.lote_mp = jusante.lote_mp
  }
  if (modo.value === 'cliente' && clienteId.value) {
    query.cliente_id = String(clienteId.value)
  }

  router.replace({ query })
}

watch(modo, (novo) => {
  erro.value = ''
  sincronizarUrl()
  if (novo === 'busca' && !resultadosBusca.value.length) consultarBusca()
})

onMounted(() => {
  if (modo.value === 'cliente' && clienteId.value) consultarCliente()
  if (modo.value === 'montante' && codigoLote.value) consultarMontante()
  if (modo.value === 'jusante' && jusante.materia_prima_id) consultarJusante()
  if (modo.value === 'busca') consultarBusca()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Rastreabilidade</h1>
      <p class="texto-secundario">Descubra de onde veio e para quem foi cada lote.</p>
      <ComoFunciona topico="rastrear-lote">
        <p>
          A consulta junta os três registros do sistema: o recebimento diz de qual fornecedor veio
          a matéria-prima, o lote de produção diz o que foi usado, e a expedição diz qual cliente
          recebeu. Nada é lançado nesta tela.
        </p>
        <p>
          Recall é o recolhimento de um produto que já saiu. Se uma matéria-prima deu problema, a
          aba "Recall por matéria-prima" mostra os lotes que a usaram e os clientes a avisar.
        </p>
        <p>
          Com a etiqueta na mão, use Ler etiqueta. A etiqueta do lote abre a consulta por lote
          de produção, e a do recebimento abre o recall por matéria-prima.
        </p>
      </ComoFunciona>
      <div>
        <LerEtiqueta uso="rastreabilidade" @lido="abrirPelaEtiqueta" />
      </div>
    </header>
    <SeletorDeAbas v-model="modo" :abas="modos" rotulo="Tipo de consulta" variante="sublinhada">
    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <template v-if="modo === 'montante'">
          <div class="pilha">
            <h2>De onde veio e para onde foi este lote?</h2>
            <p class="texto-secundario">
              Mostra a matéria-prima consumida com o fornecedor, e os clientes que receberam o lote.
            </p>
          </div>
          <form class="consulta" @submit.prevent="consultarMontante">
            <CampoBusca
              v-model="codigoLote"
              rotulo="Código do lote de produção"
              placeholder="Digite o código ou o produto"
              :buscar="lotesPeloCodigo"
              :opcao-atual="opcaoPeloCodigo(codigoLote)"
              ajuda="Escolha na lista ou digite o código impresso na embalagem."
              @escolher="$event && consultarMontante()"
            />
            <button class="botao botao--primario" type="submit" :disabled="carregando">
              {{ carregando ? 'Consultando…' : 'Rastrear' }}
            </button>
          </form>
        </template>
        <template v-else-if="modo === 'jusante'">
          <div class="pilha">
            <h2>Uma matéria-prima deu problema. Quem precisa ser avisado?</h2>
            <p class="texto-secundario">
              Informe a matéria-prima e o lote do fornecedor. O sistema mostra os lotes de produção que
              a usaram e os clientes que receberam esses lotes.
            </p>
          </div>
          <form class="consulta consulta--jusante" @submit.prevent="consultarJusante">
            <CampoBusca
              :model-value="jusante.materia_prima_id"
              rotulo="Matéria-prima"
              placeholder="Digite o nome"
              :buscar="materiasPrimasDaConsulta"
              @update:model-value="trocarMateriaPrimaDoRecall"
            />
            <CampoBusca
              v-model="jusante.lote_mp"
              rotulo="Lote da matéria-prima"
              :placeholder="jusante.materia_prima_id ? 'Digite o lote do fornecedor' : 'Escolha a matéria-prima primeiro'"
              :desabilitado="!jusante.materia_prima_id"
              :buscar="entregasPeloLoteDoFornecedor"
              :opcao-atual="opcaoPeloCodigo(jusante.lote_mp)"
              ajuda="Número que veio na nota ou na embalagem do fornecedor. O código do recebimento, que começa com ENT, também serve."
              @escolher="$event && consultarJusante()"
            />
            <button class="botao botao--primario" type="submit" :disabled="carregando">
              {{ carregando ? 'Consultando…' : 'Rastrear' }}
            </button>
          </form>
        </template>
        <template v-else-if="modo === 'cliente'">
          <div class="pilha">
            <h2>O que este cliente recebeu?</h2>
            <p class="texto-secundario">
              Útil quando a reclamação chega pelo cliente: mostra todos os lotes entregues a ele.
            </p>
          </div>
          <form class="consulta" @submit.prevent="consultarCliente">
            <CampoBusca
              v-model="clienteId"
              rotulo="Cliente"
              placeholder="Digite o nome, a cidade ou o CNPJ"
              :buscar="clientesDaConsulta"
              @escolher="$event && consultarCliente()"
            />
            <button class="botao botao--primario" type="submit" :disabled="carregando">
              {{ carregando ? 'Consultando…' : 'Consultar' }}
            </button>
          </form>
        </template>
        <template v-else-if="modo === 'periodo'">
          <RelatorioDoPeriodo />
        </template>
        <template v-else>
          <div class="pilha">
            <h2>Não sabe por onde começar?</h2>
            <p class="texto-secundario">
              Busque por qualquer pedaço da informação. Cada resultado leva ao rastreamento
              completo.
            </p>
          </div>
          <BarraFiltros :ativos="filtrosBuscaExtras">
            <template #principal>
              <CampoTexto
                v-model="filtrosBusca.lote_mp"
                rotulo="Lote de origem"
                tipo="search"
                :limite-caracteres="LIMITES.NUMERO_LOTE"
              />
            </template>
            <CampoTexto
              v-model="filtrosBusca.procedencia"
              rotulo="Procedência"
              tipo="search"
              :limite-caracteres="LIMITES.PROCEDENCIA"
            />
            <CampoBusca
              v-model="filtrosBusca.materia_prima_id"
              rotulo="Matéria-prima"
              opcao-todos="Todas"
              :buscar="materiasPrimasDaConsulta"
            />
            <CampoBusca
              v-model="filtrosBusca.fornecedor_id"
              rotulo="Fornecedor"
              opcao-todos="Todos"
              :buscar="fornecedoresDaConsulta"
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
          </BarraFiltros>
        </template>
        <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
      </div>
    </div>
    <div v-if="modo === 'montante' && percursoMontante" class="cartao">
      <div class="cartao__corpo pilha pilha--md">
        <div class="resultado__barra">
          <h2>Percurso do lote</h2>
          <BotaoPdfDoLote :codigo-lote="percursoMontante.lote.codigo_lote" secundario />
        </div>
        <CadeiaMontante :percurso="percursoMontante" @ver-jusante="verJusante" @ver-cliente="verCliente" />
      </div>
    </div>
    <div v-else-if="modo === 'jusante' && percursoJusante" class="cartao">
      <div class="cartao__corpo">
        <ListaJusante :percurso="percursoJusante" />
      </div>
    </div>
    <div v-else-if="modo === 'cliente' && percursoCliente" class="cartao">
      <div class="cartao__corpo">
        <ListaCliente :percurso="percursoCliente" @ver-lote="verLote" />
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
            <EtiquetaLote :codigo="linha.lote.codigo_lote" :lote-id="linha.lote.id" />
            <span class="texto-secundario"> {{ formatarData(linha.lote.data_fabricacao) }}</span>
          </template>
          <template #celula-materia_prima="{ linha }">
            {{ linha.materia_prima?.nome ?? '—' }}
          </template>
          <template #celula-lote_mp="{ linha }">
            <EtiquetaLote :codigo="linha.lote_mp" origem />
            <span class="texto-secundario numero"> {{ linha.recebimento_codigo }}</span>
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
    </SeletorDeAbas>
  </section>
</template>
<style scoped>
.resultado__barra {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem 1.5rem;
}

.consulta {
  display: grid;
  grid-template-columns: minmax(0, 380px) auto;
  justify-content: start;
  gap: 1rem;
  align-items: start;
}

.consulta--jusante {
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) auto;
  justify-content: stretch;
}

.consulta .botao {
  margin-top: 1.55rem;
}

@media (max-width: 700px) {
  .consulta,
  .consulta--jusante {
    grid-template-columns: 1fr;
    justify-content: stretch;
  }

  .consulta .botao {
    margin-top: 0;
    width: 100%;
  }
}
</style>
