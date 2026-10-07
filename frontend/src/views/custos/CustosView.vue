<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { custosApi } from '@/api/custos'
import { mensagemDeErro } from '@/api/http'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import {
  formatarData,
  formatarMoeda,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useCadastrosStore } from '@/stores/cadastros'

const cadastros = useCadastrosStore()

const filtros = reactive({
  data_inicio: '',
  data_fim: '',
  produto_id: '',
  pagina: 1,
})

const lotes = ref([])
const resumo = ref(null)
const porProduto = ref([])
const paginacao = ref({ ultimaPagina: 1, total: 0 })
const carregando = ref(false)
const erro = ref('')
const mostrarRecorte = ref(false)

const colunasLotes = [
  { chave: 'codigo_lote', rotulo: 'Lote' },
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'data_fabricacao', rotulo: 'Fabricação' },
  { chave: 'quantidade_produzida', rotulo: 'Produzido', alinhamento: 'direita' },
  { chave: 'custo_materia_prima', rotulo: 'Custo de MP', alinhamento: 'direita' },
  { chave: 'custo_unitario', rotulo: 'Custo MP/un.', alinhamento: 'direita' },
]

const colunasProduto = [
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'quantidade_lotes', rotulo: 'Lotes', alinhamento: 'direita' },
  { chave: 'volume_produzido', rotulo: 'Volume', alinhamento: 'direita' },
  { chave: 'custo_materia_prima', rotulo: 'Custo de MP', alinhamento: 'direita' },
  { chave: 'custo_unitario_medio', rotulo: 'Custo MP/un. médio', alinhamento: 'direita' },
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
      produto_id: filtros.produto_id || undefined,
      page: filtros.pagina,
    })

    lotes.value = resposta.data
    resumo.value = resposta.resumo
    porProduto.value = resposta.por_produto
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

function limparFiltros() {
  Object.assign(filtros, { data_inicio: '', data_fim: '', produto_id: '', pagina: 1 })
}

onMounted(() => {
  cadastros.carregar()
  carregar()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Custo de matéria-prima</h1>
      <p class="texto-secundario">
        Derivado do registro de produção: para cada lote, a quantidade consumida multiplicada
        pelo preço pago na entrega. É apuração por <strong>medição</strong>: nada aqui é
        estimado, e não há lançamento de custo nesta tela.
      </p>
    </header>
    <div class="cartao">
      <div class="cartao__corpo">
        <div class="filtros">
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
          <CampoSelecao
            v-model="filtros.produto_id"
            rotulo="Produto"
            placeholder="Todos"
            :opcoes="cadastros.produtosParaSelecao"
          />
          <button class="botao botao--secundario filtros__limpar" type="button" @click="limparFiltros">
            Limpar
          </button>
        </div>
      </div>
    </div>
    <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
    <template v-if="resumo">
      <div class="cartoes">
        <div class="metrica">
          <span class="metrica__rotulo">Custo de matéria-prima</span>
          <strong class="metrica__valor numero">
            {{ formatarMoeda(resumo.custo_materia_prima) }}
          </strong>
          <span class="metrica__nota">{{ resumo.quantidade_lotes }} lote(s)</span>
        </div>
        <div class="metrica">
          <span class="metrica__rotulo">Volume produzido</span>
          <strong class="metrica__valor numero">
            {{ formatarQuantidade(resumo.volume_produzido) }}
          </strong>
          <span class="metrica__nota">soma da produção dos lotes</span>
        </div>
        <div class="metrica metrica--destaque">
          <span class="metrica__rotulo">Custo de MP por unidade</span>
          <strong class="metrica__valor numero">
            {{ formatarMoeda(resumo.custo_unitario_medio) }}
          </strong>
          <span class="metrica__nota">ponderado pela produção de cada lote</span>
        </div>
      </div>
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <button
            class="botao-link recorte__alternar"
            type="button"
            :aria-expanded="mostrarRecorte"
            @click="mostrarRecorte = !mostrarRecorte"
          >
            {{ mostrarRecorte ? 'Ocultar' : 'O que este número inclui, e o que não inclui' }}
          </button>
          <template v-if="mostrarRecorte">
            <p class="texto-secundario">
              Apenas o <strong>custo direto de matéria-prima</strong>: para cada lote, a quantidade
              consumida multiplicada pelo preço pago na entrega de onde ela saiu. É apuração por
              medição: cada real é verificável na linha de consumo que o originou.
            </p>
            <p class="texto-secundario">
              <strong>Não inclui</strong> mão de obra, energia, água nem depreciação. Essas
              despesas são medidas por mês e só chegariam a um lote por um critério de rateio, que
              é escolha contábil e não fato observado na produção. Registrá-las exigiria um
              lançamento paralelo, exatamente o que este sistema dispensa. Com o custo de
              matéria-prima em mãos, você aplica o critério de rateio que conhece.
            </p>
          </template>
        </div>
      </div>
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
    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="pilha">
          <h2>Custo lote a lote</h2>
          <p class="texto-secundario">
            <strong>Custo MP/un.</strong> é o custo de matéria-prima dividido pela quantidade
            produzida. É o número que permite comparar lotes de tamanhos diferentes.
          </p>
        </div>
        <TabelaCadastro
          :colunas="colunasLotes"
          :linhas="lotes"
          :carregando="carregando"
          tem-acoes
          mensagem-vazia="Nenhum lote no período selecionado."
        >
          <template #celula-codigo_lote="{ linha }">
            <RouterLink class="codigo" :to="{ name: 'lotes.detalhe', params: { id: linha.id } }">
              {{ linha.codigo_lote }}
            </RouterLink>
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
          <template #celula-custo_materia_prima="{ linha }">
            <span class="numero">{{ formatarMoeda(linha.custo_materia_prima) }}</span>
          </template>
          <template #celula-custo_unitario="{ linha }">
            <strong class="numero">{{ formatarMoeda(linha.custo_unitario) }}</strong>
          </template>
          <template #acoes="{ linha }">
            <RouterLink class="botao-link" :to="{ name: 'lotes.detalhe', params: { id: linha.id } }">
              Ver lote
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
.filtros {
  display: grid;
  grid-template-columns: 160px 160px minmax(0, 1fr) auto;
  gap: 1rem;
  align-items: end;
}

.filtros__limpar {
  min-height: var(--alvo);
}

.cartoes {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 1rem;
}

.metrica {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  padding: 1.6rem 1.5rem;
  background: var(--branco);
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  box-shadow: var(--sombra);
}

.metrica--destaque {
  border-color: #c4e2d0;
  background: var(--verde-100);
}

.metrica__rotulo {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.metrica__valor {
  font-size: var(--tipo-titulo);
  font-weight: 700;
  letter-spacing: -0.02em;
  color: var(--verde-900);
}

.metrica__nota {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.recorte__alternar {
  align-self: flex-start;
  font-size: var(--tipo-compacto);
}

.codigo {
  font-family: var(--fonte-num);
  font-weight: 700;
  text-decoration: none;
}

.codigo:hover {
  text-decoration: underline;
}

@media (max-width: 860px) {
  .filtros {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filtros__limpar {
    grid-column: 1 / -1;
  }
}

@media (max-width: 560px) {
  .filtros {
    grid-template-columns: 1fr;
  }
}
</style>
