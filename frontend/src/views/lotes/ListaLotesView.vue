<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import AcoesDaLinha from '@/components/ui/AcoesDaLinha.vue'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CabecalhoPagina from '@/components/ui/CabecalhoPagina.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ConfirmarExclusao from '@/components/ui/ConfirmarExclusao.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useExclusao } from '@/composables/useExclusao'
import {
  descreverPeriodo,
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
  plural,
} from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useCadastrosStore } from '@/stores/cadastros'

const auth = useAuthStore()
const cadastros = useCadastrosStore()

const lotes = ref([])
const paginacao = ref({ ultimaPagina: 1, total: 0 })
const carregando = ref(false)
const erro = ref('')

const filtros = reactive({
  codigo_lote: '',
  produto_id: '',
  data_inicio: '',
  data_fim: '',
  pagina: 1,
})

const colunas = computed(() => [
  { chave: 'codigo_lote', rotulo: 'Lote' },
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'data_fabricacao', rotulo: 'Fabricação' },
  { chave: 'quantidade_produzida', rotulo: 'Produzido', alinhamento: 'direita' },
  { chave: 'rendimento', rotulo: 'Rendimento', alinhamento: 'direita' },
  ...(auth.pode('custos.ver') ? [{ chave: 'custo_unitario', rotulo: 'Custo por unidade', alinhamento: 'direita' }] : []),
])

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resposta = await lotesApi.listar({
      codigo_lote: filtros.codigo_lote || undefined,
      produto_id: filtros.produto_id || undefined,
      data_inicio: filtros.data_inicio || undefined,
      data_fim: filtros.data_fim || undefined,
      page: filtros.pagina,
    })

    lotes.value = resposta.data
    paginacao.value = {
      ultimaPagina: resposta.meta.last_page,
      total: resposta.meta.total,
    }
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar os lotes.')
    lotes.value = []
  } finally {
    carregando.value = false
  }
}

let debounce
watch(
  () => [filtros.codigo_lote, filtros.produto_id, filtros.data_inicio, filtros.data_fim],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filtros.pagina = 1
      carregar()
    }, 350)
  },
)

watch(() => filtros.pagina, carregar)

const temFiltro = computed(() =>
  Boolean(filtros.codigo_lote || filtros.produto_id || filtros.data_inicio || filtros.data_fim),
)

const periodo = computed(() =>
  filtros.data_inicio || filtros.data_fim
    ? `fabricados ${descreverPeriodo(filtros.data_inicio, filtros.data_fim)}`
    : 'todo o histórico',
)

const filtrosExtras = computed(
  () => [filtros.produto_id, filtros.data_inicio, filtros.data_fim].filter(Boolean).length,
)

function limparFiltros() {
  Object.assign(filtros, {
    codigo_lote: '',
    produto_id: '',
    data_inicio: '',
    data_fim: '',
    pagina: 1,
  })
}

const exclusao = reactive(
  useExclusao({
    excluir: (lote) => lotesApi.excluir(lote.id),
    mensagemDeSucesso: (lote) => `Lote ${lote.codigo_lote} excluído das consultas.`,
    aoExcluir: carregar,
  }),
)

onMounted(() => {
  cadastros.carregar()
  carregar()
})
</script>

<template>
  <section class="pilha pilha--md">
    <CabecalhoPagina
      titulo="Lotes de produção"
      :descricao="
        auth.pode('custos.ver')
          ? 'Todos os lotes produzidos, com rendimento e custo de cada um.'
          : 'Todos os lotes produzidos, com o rendimento de cada um.'
      "
    >
      <template #ajuda>
        <p v-if="auth.pode('custos.ver')">
          Rendimento e custo de matéria-prima são calculados a partir do próprio lote, sem
          lançamento adicional. Para corrigir um desses números, edite o lote.
        </p>
        <p v-else>
          O rendimento é calculado a partir do próprio lote, sem lançamento adicional. Para
          corrigir esse número, edite o lote.
        </p>
      </template>
      <template v-if="auth.pode('lotes.registrar')" #acoes>
        <RouterLink class="botao botao--primario" :to="{ name: 'lotes.novo' }">Registrar lote</RouterLink>
      </template>
    </CabecalhoPagina>

    <BarraFiltros :ativos="filtrosExtras" :pode-limpar="temFiltro" @limpar="limparFiltros">
      <template #principal>
        <CampoTexto
          v-model="filtros.codigo_lote"
          rotulo="Código do lote"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
      <CampoSelecao
        v-model="filtros.produto_id"
        rotulo="Produto"
        placeholder="Todos"
        :opcoes="cadastros.produtosParaSelecao"
      />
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
    </BarraFiltros>

    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(paginacao.total, 'lote', 'lotes') }}</h2>
        <span class="secao-cab__meta">{{ periodo }}</span>
      </div>

      <TabelaCadastro
        :colunas="colunas"
        :linhas="lotes"
        :carregando="carregando"
        :erro="erro"
        :recarregar="carregar"
        :colunas-celular="auth.pode('custos.ver') ? 2 : 3"
        destaque="produto"
        cabecalho-fixo
        tem-acoes
        :mensagem-vazia="temFiltro ? 'Nenhum lote para os filtros aplicados.' : 'Nenhum lote de produção registrado ainda.'"
      >
        <template #vazio>
          <button v-if="temFiltro" class="botao botao--secundario" type="button" @click="limparFiltros">
            Limpar filtros
          </button>
          <RouterLink v-else-if="auth.pode('lotes.registrar')" class="botao botao--primario" :to="{ name: 'lotes.novo' }">
            Registrar o primeiro lote
          </RouterLink>
        </template>
        <template #acoes="{ linha }">
          <AcoesDaLinha
            :rotulo="`lote ${linha.codigo_lote}`"
            :acoes="linha.acoes"
            :ver="{ name: 'lotes.detalhe', params: { id: linha.id } }"
            :editar="{ name: 'lotes.editar', params: { id: linha.id } }"
            @excluir="exclusao.pedir(linha)"
          />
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

        <template #celula-rendimento="{ linha }">
          <span class="numero">{{ formatarPercentual(linha.indicadores?.rendimento_pct) }}</span>
        </template>

        <template #celula-custo_unitario="{ linha }">
          <span class="numero">{{ formatarMoeda(linha.custos_calculados?.custo_unitario) }}</span>
        </template>
      </TabelaCadastro>

      <PaginacaoSimples
        v-model="filtros.pagina"
        :ultima-pagina="paginacao.ultimaPagina"
        :total="paginacao.total"
      />
    </div>

    <ConfirmarExclusao
      :aberto="Boolean(exclusao.alvo)"
      titulo="Excluir lote"
      pergunta="Excluir o lote"
      :registro="exclusao.alvo?.codigo_lote"
      consequencia="O lote sai das listagens e dos indicadores, mas fica guardado no banco de dados e na auditoria. Lote que já saiu numa expedição não pode ser excluído."
      :erro="exclusao.erro"
      :excluindo="exclusao.excluindo"
      @confirmar="exclusao.confirmar()"
      @cancelar="exclusao.cancelar()"
    />
  </section>
</template>

