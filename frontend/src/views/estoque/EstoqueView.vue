<script setup>
import { onMounted, ref, watch } from 'vue'

import { useRoute, useRouter } from 'vue-router'

import { buscarMateriasPrimas } from '@/api/busca'
import { estoqueApi } from '@/api/estoque'
import { produtoAcabadoApi } from '@/api/expedicoes'
import { mensagemDeErro } from '@/api/http'
import ListaDeAlertas from '@/components/estoque/ListaDeAlertas.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import SeletorDeAbas from '@/components/ui/SeletorDeAbas.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { formatarData, formatarPrazo, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { useAlertasStore } from '@/stores/alertas'

const route = useRoute()
const router = useRouter()

const alertas = useAlertasStore()

const saldos = ref([])
const resumo = ref(null)
const lotes = ref([])
const carregando = ref(false)
const erro = ref('')

const materiaPrimaSelecionada = ref('')
const somenteComSaldo = ref(true)
const verTodosOsAlertas = ref(false)

const LIMITE_DE_ALERTAS = 4

const prazosDeAlerta = alertas.prazos.map((dias) => ({ valor: dias, rotulo: `${dias} dias` }))

function trocarPrazo(valor) {
  verTodosOsAlertas.value = false
  alertas.definirPrazo(Number(valor))
}

const colunasSaldo = [
  { chave: 'nome', rotulo: 'Matéria-prima' },
  { chave: 'total_recebido', rotulo: 'Recebido', alinhamento: 'direita' },
  { chave: 'total_consumido', rotulo: 'Consumido', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Saldo', alinhamento: 'direita' },
  { chave: 'estoque_minimo', rotulo: 'Mínimo', alinhamento: 'direita' },
]

const colunasLotes = [
  { chave: 'codigo', rotulo: 'Código' },
  { chave: 'numero_lote', rotulo: 'Lote do fornecedor' },
  { chave: 'materia_prima', rotulo: 'Matéria-prima' },
  { chave: 'fornecedor', rotulo: 'Fornecedor' },
  { chave: 'quantidade_recebida', rotulo: 'Recebido', alinhamento: 'direita' },
  { chave: 'quantidade_consumida', rotulo: 'Consumido', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Saldo', alinhamento: 'direita' },
  { chave: 'data_validade', rotulo: 'Validade' },
]

const materiasPrimasDoFiltro = buscarMateriasPrimas()

const opcoesSaldo = [
  { valor: true, rotulo: 'Só com saldo' },
  { valor: false, rotulo: 'Todos os lotes' },
]

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const [resSaldo] = await Promise.all([estoqueApi.saldo(), alertas.atualizar({ forcar: true })])
    saldos.value = resSaldo.data
    resumo.value = resSaldo.resumo
    await carregarLotes()
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar o estoque.')
  } finally {
    carregando.value = false
  }
}

async function carregarLotes() {
  lotes.value = await estoqueApi.porLote({
    materia_prima_id: materiaPrimaSelecionada.value || undefined,
    com_saldo: somenteComSaldo.value ? 1 : undefined,
  })
}

const abas = [
  { valor: 'materia', rotulo: 'Matéria-prima' },
  { valor: 'produto', rotulo: 'Produto acabado' },
]
const aba = ref(route.query.aba === 'produto' ? 'produto' : 'materia')
const produtoAcabado = ref(null)
const paginaDeProduto = ref(1)

const colunasProduto = [
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'quantidade_produzida', rotulo: 'Produzido', alinhamento: 'direita' },
  { chave: 'quantidade_expedida', rotulo: 'Expedido', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Na agroindústria', alinhamento: 'direita' },
  { chave: 'lotes_com_saldo', rotulo: 'Lotes', alinhamento: 'direita' },
]

const colunasLoteProduto = [
  { chave: 'codigo_lote', rotulo: 'Lote' },
  { chave: 'produto', rotulo: 'Produto' },
  { chave: 'data_validade', rotulo: 'Validade' },
  { chave: 'saldo', rotulo: 'Disponível', alinhamento: 'direita' },
]

async function carregarProdutoAcabado() {
  try {
    produtoAcabado.value = await produtoAcabadoApi.lotesComSaldo({ page: paginaDeProduto.value })
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar o estoque de produto acabado.')
  }
}

watch(paginaDeProduto, carregarProdutoAcabado)

watch(aba, (valor) => {
  router.replace({ query: valor === 'produto' ? { aba: 'produto' } : {} })
  if (valor === 'produto' && !produtoAcabado.value) carregarProdutoAcabado()
})

onMounted(async () => {
  if (aba.value === 'produto') carregarProdutoAcabado()
  await carregar()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Estoque</h1>
      <p class="texto-secundario">Quanto há de matéria-prima e de produto acabado, e o que vence primeiro.</p>
      <ComoFunciona topico="consultar-estoque">
        <p>
          Nenhum saldo é lançado à mão. Matéria-prima é
          <strong>o que foi recebido menos o que os lotes consumiram</strong>; produto acabado é
          <strong>o que foi produzido menos o que foi expedido</strong>.
        </p>
        <p>Para corrigir um saldo, corrija o recebimento, o lote ou a expedição que deu origem a ele.</p>
      </ComoFunciona>
    </header>

    <p v-if="erro || alertas.erro" class="alerta alerta--erro" role="alert">{{ erro || alertas.erro }}</p>

    <div v-if="alertas.dados" id="alertas" :class="alertas.total ? 'quadro-atencao' : 'cartao'">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="alertas__cabecalho">
          <div class="pilha">
            <h2 :class="{ 'quadro-atencao__titulo': alertas.total }">Precisa de atenção</h2>
            <p class="texto-secundario">
              {{ alertas.total ? plural(alertas.total, 'item', 'itens') : 'Nenhum item' }} para
              conferir agora.
            </p>
          </div>
          <CampoSelecao
            :model-value="alertas.dias"
            rotulo="Avisar validade com"
            :opcoes="prazosDeAlerta"
            @update:model-value="trocarPrazo"
          />
        </div>

        <ListaDeAlertas
          v-if="alertas.total"
          :itens="alertas.itens"
          :limite="verTodosOsAlertas ? 0 : LIMITE_DE_ALERTAS"
        />

        <button
          v-if="alertas.itens.length > LIMITE_DE_ALERTAS"
          class="botao-link"
          type="button"
          :aria-expanded="verTodosOsAlertas"
          @click="verTodosOsAlertas = !verTodosOsAlertas"
        >
          {{
            verTodosOsAlertas
              ? 'Mostrar menos'
              : `Ver os outros ${alertas.itens.length - LIMITE_DE_ALERTAS}`
          }}
        </button>

        <p v-if="!alertas.total" class="texto-secundario">
          Nada para repor, e nenhum lote de matéria-prima ou de produto vencendo nos próximos
          {{ alertas.dias }} dias.
        </p>
      </div>
    </div>

    <SeletorDeAbas v-model="aba" :abas="abas" rotulo="Tipo de estoque">

    <template v-if="aba === 'produto'">
      <EstadoCarregando v-if="!produtoAcabado" rotulo="Carregando o estoque de produto acabado…" />
      <template v-else>
        <div class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <h2>Saldo por produto</h2>
            <TabelaCadastro
              :colunas="colunasProduto"
              :linhas="produtoAcabado.resumo.map((l) => ({ ...l, id: l.produto_id }))"
              mensagem-vazia="Nenhum lote produzido ainda."
            >
              <template #celula-quantidade_produzida="{ linha }">
                <span class="numero">{{ formatarQuantidade(linha.quantidade_produzida, linha.unidade_medida) }}</span>
              </template>
              <template #celula-quantidade_expedida="{ linha }">
                <span class="numero">{{ formatarQuantidade(linha.quantidade_expedida, linha.unidade_medida) }}</span>
              </template>
              <template #celula-saldo="{ linha }">
                <strong class="numero">{{ formatarQuantidade(linha.saldo, linha.unidade_medida) }}</strong>
              </template>
              <template #celula-lotes_com_saldo="{ linha }">
                <span class="com-selo">
                  <span class="numero">{{ linha.lotes_com_saldo }}</span>
                  <span v-if="linha.lotes_vencidos_com_saldo" class="etiqueta etiqueta--erro">
                    {{ plural(linha.lotes_vencidos_com_saldo, 'vencido', 'vencidos') }}
                  </span>
                </span>
              </template>
            </TabelaCadastro>
          </div>
        </div>

        <div class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <div class="pilha">
              <h2>Lotes à disposição para expedir</h2>
              <p class="texto-secundario">
                {{ plural(produtoAcabado.meta.total, 'lote com saldo', 'lotes com saldo') }}, do que vence
                primeiro para o último. É nesta ordem que devem sair.
              </p>
            </div>
            <TabelaCadastro
              :colunas="colunasLoteProduto"
              :linhas="produtoAcabado.data"
              tem-acoes
              mensagem-vazia="Todo o produto fabricado já foi expedido."
            >
              <template #celula-codigo_lote="{ linha }">
                <EtiquetaLote :codigo="linha.codigo_lote" :lote-id="linha.id" />
              </template>
              <template #celula-produto="{ linha }">{{ linha.produto.nome }}</template>
              <template #celula-data_validade="{ linha }">
                <span class="com-selo">
                  <span class="numero">{{ formatarData(linha.data_validade) }}</span>
                  <span
                    v-if="linha.dias_para_vencer !== null && linha.dias_para_vencer <= alertas.dias"
                    class="etiqueta"
                    :class="linha.dias_para_vencer < 0 ? 'etiqueta--erro' : 'etiqueta--alerta'"
                  >
                    {{ formatarPrazo(linha.dias_para_vencer, true) }}
                  </span>
                </span>
              </template>
              <template #celula-saldo="{ linha }">
                <strong class="numero">{{ formatarQuantidade(linha.saldo, linha.unidade_medida) }}</strong>
              </template>
              <template #acoes="{ linha }">
                <RouterLink
                  v-if="linha.dias_para_vencer === null || linha.dias_para_vencer >= 0"
                  class="botao-link"
                  :to="{ name: 'expedicoes.nova' }"
                >
                  Expedir
                </RouterLink>
                <span v-else class="etiqueta etiqueta--erro">descartar</span>
              </template>
            </TabelaCadastro>
            <PaginacaoSimples
              v-model="paginaDeProduto"
              :ultima-pagina="produtoAcabado.meta.last_page"
              :total="produtoAcabado.meta.total"
            />
          </div>
        </div>
      </template>
    </template>

    <EstadoCarregando v-else-if="carregando && !resumo" rotulo="Carregando o estoque de matéria-prima…" />
    <template v-if="aba === 'materia' && resumo">
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Saldo por matéria-prima</h2>
            <p class="texto-secundario">
              {{ plural(resumo.materias_primas, 'matéria-prima', 'matérias-primas') }},
              {{ resumo.abaixo_do_minimo }} abaixo do mínimo
            </p>
          </div>
          <TabelaCadastro :colunas="colunasSaldo" :linhas="saldos" :carregando="false">
            <template #celula-nome="{ linha }">
              <span class="com-selo">
                {{ linha.nome }}
                <span v-if="linha.saldo_incompleto" class="etiqueta etiqueta--aviso" :title="`${plural(linha.recebimentos_sem_quantidade, 'recebimento', 'recebimentos')} sem quantidade conhecida`">
                  saldo parcial
                </span>
              </span>
            </template>
            <template #celula-total_recebido="{ linha }">
              <span class="numero">{{ formatarQuantidade(linha.total_recebido, linha.unidade_medida) }}</span>
            </template>
            <template #celula-total_consumido="{ linha }">
              <span class="numero">{{ formatarQuantidade(linha.total_consumido, linha.unidade_medida) }}</span>
            </template>
            <template #celula-saldo="{ linha }">
              <span class="com-selo">
                <strong class="numero" :class="{ 'numero--alerta': linha.abaixo_do_minimo }">
                  {{ formatarQuantidade(linha.saldo, linha.unidade_medida) }}
                </strong>
                <span v-if="linha.abaixo_do_minimo" class="etiqueta etiqueta--alerta">abaixo do mínimo</span>
              </span>
            </template>
            <template #celula-estoque_minimo="{ linha }">
              <span class="numero texto-secundario">
                {{ linha.estoque_minimo === null ? '—' : formatarQuantidade(linha.estoque_minimo) }}
              </span>
            </template>
          </TabelaCadastro>
          <p class="texto-secundario">
            Matéria-prima sem mínimo cadastrado não gera alerta. Fruta fresca, por exemplo, é
            comprada por demanda, e um mínimo ali dispararia aviso o tempo todo sem significar nada.
          </p>
        </div>
      </div>
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="secao__topo">
            <div class="pilha">
              <h2>Saldo lote a lote</h2>
              <p class="texto-secundario">
                De qual recebimento ainda há sobra, e qual vence primeiro. Ordenado por validade.
              </p>
            </div>
            <div class="controles">
              <CampoBusca
                v-model="materiaPrimaSelecionada"
                rotulo="Matéria-prima"
                opcao-todos="Todas"
                :buscar="materiasPrimasDoFiltro"
                @update:model-value="carregarLotes"
              />
              <CampoSelecao
                v-model="somenteComSaldo"
                rotulo="Exibir"
                :opcoes="opcoesSaldo"
                @update:model-value="carregarLotes"
              />
            </div>
          </div>
          <TabelaCadastro
            :colunas="colunasLotes"
            :linhas="lotes"
            :carregando="false"
            mensagem-vazia="Nenhum lote de matéria-prima com saldo."
          >
            <template #celula-codigo="{ linha }">
              <strong class="numero">{{ linha.codigo }}</strong>
            </template>
            <template #celula-numero_lote="{ linha }">
              <EtiquetaLote :codigo="linha.numero_lote" origem />
            </template>
            <template #celula-materia_prima="{ linha }">
              {{ linha.materia_prima.nome }}
            </template>
            <template #celula-fornecedor="{ linha }">
              {{ linha.fornecedor ?? '—' }}
            </template>
            <template #celula-quantidade_recebida="{ linha }">
              <span class="numero">
                {{ formatarQuantidade(linha.quantidade_recebida, linha.materia_prima.unidade_medida) }}
              </span>
            </template>
            <template #celula-quantidade_consumida="{ linha }">
              <span class="numero">
                {{ formatarQuantidade(linha.quantidade_consumida, linha.materia_prima.unidade_medida) }}
              </span>
            </template>
            <template #celula-saldo="{ linha }">
              <strong class="numero">
                {{ formatarQuantidade(linha.saldo, linha.materia_prima.unidade_medida) }}
              </strong>
            </template>
            <template #celula-data_validade="{ linha }">
              <span class="com-selo">
                <span class="numero">{{ formatarData(linha.data_validade) }}</span>
                <span
                  v-if="linha.dias_para_vencer !== null && linha.dias_para_vencer <= alertas.dias"
                  class="etiqueta"
                  :class="linha.dias_para_vencer < 0 ? 'etiqueta--erro' : 'etiqueta--alerta'"
                >
                  {{ formatarPrazo(linha.dias_para_vencer, true) }}
                </span>
              </span>
            </template>
          </TabelaCadastro>
        </div>
      </div>
    </template>
    </SeletorDeAbas>
  </section>
</template>
<style scoped>
.alertas__cabecalho {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: var(--espaco-3, 1rem);
}

.alertas__cabecalho .campo {
  min-width: 11rem;
}

.secao__topo {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1.5rem;
  flex-wrap: wrap;
}

.controles {
  display: grid;
  grid-template-columns: repeat(2, minmax(150px, 1fr));
  gap: 0.75rem;
}

.numero--alerta {
  color: var(--atencao-texto);
}

@media (max-width: 860px) {
  .controles {
    width: 100%;
  }
}
</style>
