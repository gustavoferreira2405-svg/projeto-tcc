<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { buscarProdutos } from '@/api/busca'
import { custosApi } from '@/api/custos'
import { mensagemDeErro } from '@/api/http'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import AvisoSemDestaque from '@/components/painel/AvisoSemDestaque.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import {
  descreverPeriodo,
  formatarData,
  formatarMoeda,
  formatarQuantidade,
  plural,
} from '@/composables/useFormatacao'
import { EM_DESTAQUE, OPCOES_FIXAS_DE_PRODUTO, parametrosDoProduto } from '@/composables/useFiltroDeProduto'
import { LIMITES } from '@/limites'

const produtosDoFiltro = buscarProdutos()

const filtros = reactive({
  data_inicio: '',
  data_fim: '',
  produto_id: '',
  pagina: 1,
})

const lotes = ref([])
const resumo = ref(null)
const porProduto = ref([])
const destaques = ref(null)
const paginacao = ref({ ultimaPagina: 1, total: 0 })
const carregando = ref(false)
const erro = ref('')
const mostrarRecorte = ref(false)

const colunasLotes = [
  { chave: 'codigo_lote', rotulo: 'Lote' },
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'data_fabricacao', rotulo: 'Fabricação' },
  { chave: 'quantidade_produzida', rotulo: 'Produzido', alinhamento: 'direita' },
  { chave: 'custo_materia_prima', rotulo: 'Custo de matéria-prima', alinhamento: 'direita' },
  { chave: 'custo_unitario', rotulo: 'Custo por unidade', alinhamento: 'direita' },
]

const colunasProduto = [
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'quantidade_lotes', rotulo: 'Lotes', alinhamento: 'direita' },
  { chave: 'volume_produzido', rotulo: 'Volume', alinhamento: 'direita' },
  { chave: 'custo_materia_prima', rotulo: 'Custo de matéria-prima', alinhamento: 'direita' },
  { chave: 'custo_unitario_medio', rotulo: 'Custo médio por unidade', alinhamento: 'direita' },
]

const produtoMaisCaro = computed(() => {
  if (porProduto.value.length < 2) return null
  return [...porProduto.value]
    .filter((p) => p.custo_unitario_medio !== null)
    .sort((a, b) => Number(b.custo_unitario_medio) - Number(a.custo_unitario_medio))[0]
})

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resposta = await custosApi.comparativo({
      data_inicio: filtros.data_inicio || undefined,
      data_fim: filtros.data_fim || undefined,
      ...parametrosDoProduto(filtros.produto_id),
      page: filtros.pagina,
    })

    lotes.value = resposta.data
    resumo.value = resposta.resumo
    porProduto.value = resposta.por_produto
    destaques.value = resposta.destaques ?? null
    paginacao.value = {
      ultimaPagina: resposta.meta.last_page,
      total: resposta.meta.total,
    }
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar os custos.')
    lotes.value = []
    resumo.value = null
    porProduto.value = []
  } finally {
    carregando.value = false
  }
}

let debounce
watch(
  () => [filtros.data_inicio, filtros.data_fim, filtros.produto_id],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filtros.pagina = 1
      carregar()
    }, 350)
  },
)

watch(() => filtros.pagina, carregar)

const semDestaques = computed(() => filtros.produto_id === EM_DESTAQUE && destaques.value?.em_uso === 0)

const temFiltro = computed(() => Boolean(filtros.data_inicio || filtros.data_fim || filtros.produto_id))

const filtrosAtivos = computed(
  () => [filtros.data_inicio, filtros.data_fim, filtros.produto_id].filter(Boolean).length,
)

const periodo = computed(() => {
  const texto = descreverPeriodo(filtros.data_inicio, filtros.data_fim)
  return texto.charAt(0).toUpperCase() + texto.slice(1)
})

const unidadeDoVolume = computed(() => {
  const unidades = new Set(porProduto.value.map((p) => p.unidade_medida))
  return unidades.size === 1 ? [...unidades][0] : ''
})

function limparFiltros() {
  Object.assign(filtros, { data_inicio: '', data_fim: '', produto_id: '', pagina: 1 })
}

onMounted(carregar)
</script>
<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Custo de matéria-prima</h1>
      <p class="texto-secundario">
        Quanto custou a matéria-prima de cada lote e de cada produto. {{ periodo }}.
      </p>
      <ComoFunciona topico="consultar-custo">
        <p>
          O custo sai do registro de produção: para cada lote, a quantidade consumida de cada
          matéria-prima vezes o preço pago no recebimento de onde ela saiu.
        </p>
        <p>É um valor medido, não estimado. Não há lançamento de custo nesta tela.</p>
      </ComoFunciona>
    </header>
    <BarraFiltros :ativos="filtrosAtivos" :pode-limpar="temFiltro" @limpar="limparFiltros">
      <CampoTexto
        v-model="filtros.data_inicio"
        rotulo="Fabricados de"
        tipo="date"
        :minimo="LIMITES.DATA_MINIMA"
        :maximo="LIMITES.HOJE"
      />
      <CampoTexto
        v-model="filtros.data_fim"
        rotulo="Até"
        tipo="date"
        :minimo="filtros.data_inicio || LIMITES.DATA_MINIMA"
        :maximo="LIMITES.HOJE"
      />
      <CampoBusca
        v-model="filtros.produto_id"
        rotulo="Produto"
        opcao-todos="Todos"
        :opcoes-fixas="OPCOES_FIXAS_DE_PRODUTO"
        :buscar="produtosDoFiltro"
      />
    </BarraFiltros>
    <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
    <AvisoSemDestaque v-if="semDestaques" />
    <template v-if="resumo && !semDestaques">
      <section class="regua" aria-label="Custo no período">
        <dl class="regua__linha">
          <div class="regua__item">
            <dt>Custo de matéria-prima</dt>
            <dd class="regua__valor regua__valor--destaque numero">
              {{ formatarMoeda(resumo.custo_materia_prima) }}
            </dd>
            <dd class="regua__nota">em {{ plural(resumo.quantidade_lotes, 'lote', 'lotes') }}</dd>
          </div>
          <div class="regua__item">
            <dt>Volume produzido</dt>
            <dd class="regua__valor regua__valor--destaque numero">
              {{ formatarQuantidade(resumo.volume_produzido, unidadeDoVolume) }}
            </dd>
            <dd class="regua__nota">soma da produção dos lotes</dd>
          </div>
          <div class="regua__item">
            <dt>Custo por unidade</dt>
            <dd class="regua__valor regua__valor--destaque numero">
              {{ formatarMoeda(resumo.custo_unitario_medio) }}
            </dd>
            <dd class="regua__nota">ponderado pela produção de cada lote</dd>
          </div>
        </dl>
        <div class="regua__rodape">
          <button
            class="botao-link"
            type="button"
            :aria-expanded="mostrarRecorte"
            @click="mostrarRecorte = !mostrarRecorte"
          >
            {{ mostrarRecorte ? 'Ocultar' : 'O que este custo inclui, e o que não inclui' }}
          </button>
          <div v-if="mostrarRecorte" class="regua__explicacoes">
            <p>
              Apenas o <strong>custo direto de matéria-prima</strong>: para cada lote, a quantidade
              consumida vezes o preço pago no recebimento de onde ela saiu. Cada real pode ser conferido
              na linha de consumo que deu origem a ele.
            </p>
            <p>
              <strong>Não inclui</strong> mão de obra, energia, água nem depreciação. Essas
              despesas são medidas por mês e só chegariam a um lote por um critério de rateio, que
              é escolha contábil e não fato observado na produção. Registrá-las exigiria um
              lançamento paralelo, justamente o que este sistema dispensa. Com o custo de
              matéria-prima em mãos, você aplica o critério de rateio que conhece.
            </p>
          </div>
        </div>
      </section>
      <div v-if="porProduto.length" class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Comparativo por produto</h2>
            <p v-if="produtoMaisCaro" class="texto-secundario">
              No período, <strong>{{ produtoMaisCaro.produto }}</strong> é o produto de maior custo
              por unidade: {{ formatarMoeda(produtoMaisCaro.custo_unitario_medio) }} por
              {{ produtoMaisCaro.unidade_medida }}.
            </p>
          </div>
          <TabelaCadastro :colunas="colunasProduto" :linhas="porProduto" :carregando="false">
            <template #celula-quantidade_lotes="{ linha }">
              <span class="numero">{{ linha.quantidade_lotes }}</span>
            </template>
            <template #celula-volume_produzido="{ linha }">
              <span class="numero">
                {{ formatarQuantidade(linha.volume_produzido, linha.unidade_medida) }}
              </span>
            </template>
            <template #celula-custo_materia_prima="{ linha }">
              <span class="numero">{{ formatarMoeda(linha.custo_materia_prima) }}</span>
            </template>
            <template #celula-custo_unitario_medio="{ linha }">
              <strong class="numero">{{ formatarMoeda(linha.custo_unitario_medio) }}</strong>
            </template>
          </TabelaCadastro>
        </div>
      </div>
    </template>
    <div v-if="!semDestaques" class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="pilha">
          <h2>Custo lote a lote</h2>
          <p class="texto-secundario">
            <strong>Custo por unidade</strong> é o custo de matéria-prima dividido pela quantidade
            produzida. É o número que permite comparar lotes de tamanhos diferentes.
          </p>
        </div>
        <TabelaCadastro
          :colunas="colunasLotes"
          :linhas="lotes"
          :carregando="carregando"
          :colunas-celular="3"
          mensagem-vazia="Nenhum lote no período selecionado."
        >
          <template #vazio>
            <button v-if="temFiltro" class="botao botao--secundario" type="button" @click="limparFiltros">
              Limpar filtros
            </button>
          </template>
          <template #celula-codigo_lote="{ linha }">
            <EtiquetaLote :codigo="linha.codigo_lote" :lote-id="linha.id" />
          </template>
          <template #celula-produto="{ linha }">
            {{ linha.produto?.nome ?? '—' }}
          </template>
          <template #celula-data_fabricacao="{ linha }">
            <span class="numero">{{ formatarData(linha.data_fabricacao) }}</span>
          </template>
          <template #celula-quantidade_produzida="{ linha }">
            <span class="numero">
              {{ formatarQuantidade(linha.quantidade_produzida, linha.unidade_medida) }}
            </span>
          </template>
          <template #celula-custo_materia_prima="{ linha }">
            <span class="numero">{{ formatarMoeda(linha.custo_materia_prima) }}</span>
          </template>
          <template #celula-custo_unitario="{ linha }">
            <strong class="numero">{{ formatarMoeda(linha.custo_unitario) }}</strong>
          </template>
        </TabelaCadastro>
        <PaginacaoSimples
          v-model="filtros.pagina"
          :ultima-pagina="paginacao.ultimaPagina"
          :total="paginacao.total"
        />
      </div>
    </div>
  </section>
</template>
