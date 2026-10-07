<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useCadastrosStore } from '@/stores/cadastros'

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

const colunas = [
  { chave: 'codigo_lote', rotulo: 'Lote' },
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'data_fabricacao', rotulo: 'Fabricação' },
  { chave: 'quantidade_produzida', rotulo: 'Produzido', alinhamento: 'direita' },
  { chave: 'rendimento', rotulo: 'Rendimento', alinhamento: 'direita' },
  { chave: 'custo_unitario', rotulo: 'Custo por unidade', alinhamento: 'direita' },
]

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

function limparFiltros() {
  Object.assign(filtros, {
    codigo_lote: '',
    produto_id: '',
    data_inicio: '',
    data_fim: '',
    pagina: 1,
  })
}

onMounted(() => {
  cadastros.carregar()
  carregar()
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Lotes de produção</h1>
        <p class="texto-secundario">Todos os lotes produzidos, com rendimento e custo de cada um.</p>
        <ComoFunciona>
          <p>
            Rendimento e custo de matéria-prima são calculados a partir do próprio lote, sem
            lançamento adicional. Para corrigir um desses números, edite o lote.
          </p>
        </ComoFunciona>
      </div>
      <RouterLink class="botao botao--primario" :to="{ name: 'lotes.novo' }">
        Registrar lote
      </RouterLink>
    </header>

    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="filtros">
          <CampoTexto
            v-model="filtros.codigo_lote"
            rotulo="Código do lote"
            tipo="search"
            :limite-caracteres="LIMITES.BUSCA"
          />
          <CampoSelecao
            v-model="filtros.produto_id"
            rotulo="Produto"
            placeholder="Todos"
            :opcoes="cadastros.produtosParaSelecao"
          />
          <CampoTexto
            v-model="filtros.data_inicio"
            rotulo="De"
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
          <button class="botao botao--secundario filtros__limpar" type="button" @click="limparFiltros">
            Limpar
          </button>
        </div>

        <TabelaCadastro
          :colunas="colunas"
          :linhas="lotes"
          :carregando="carregando"
          :erro="erro"
          :recarregar="carregar"
          tem-acoes
          :mensagem-vazia="temFiltro ? 'Nenhum lote para os filtros aplicados.' : 'Nenhum lote de produção registrado ainda.'"
        >
          <template #vazio>
            <button v-if="temFiltro" class="botao botao--secundario" type="button" @click="limparFiltros">
              Limpar filtros
            </button>
            <RouterLink v-else class="botao botao--primario" :to="{ name: 'lotes.novo' }">
              Registrar o primeiro lote
            </RouterLink>
          </template>
          <template #celula-codigo_lote="{ linha }">
            <EtiquetaLote :codigo="linha.codigo_lote" :lote-id="linha.id" />
          </template>

          <template #celula-produto="{ linha }">
            {{ linha.produto?.nome ?? '—' }}
          </template>

          <template #celula-data_fabricacao="{ linha }">
            {{ formatarData(linha.data_fabricacao) }}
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

          <template #acoes="{ linha }">
            <RouterLink
              class="botao-link"
              :to="{ name: 'lotes.detalhe', params: { id: linha.id } }"
            >
              Ver detalhe
            </RouterLink>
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

<style scoped>
.cabecalho {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.cabecalho .pilha {
  max-width: 62ch;
}

.cabecalho .botao {
  text-decoration: none;
}

.filtros {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 1.4fr) 150px 150px auto;
  gap: 1rem;
  align-items: end;
  padding-bottom: 0.5rem;
}

.filtros__limpar {
  min-height: var(--alvo);
}

@media (max-width: 900px) {
  .filtros {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filtros__limpar {
    grid-column: 1 / -1;
  }
}

@media (max-width: 620px) {
  .filtros {
    grid-template-columns: 1fr;
  }

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
