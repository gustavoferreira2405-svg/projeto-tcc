<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { mensagemDeErro } from '@/api/http'
import { painelApi } from '@/api/painel'
import GraficoBarras from '@/components/charts/GraficoBarras.vue'
import GraficoLinha from '@/components/charts/GraficoLinha.vue'
import { cores } from '@/components/charts/chartjs'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useCadastrosStore } from '@/stores/cadastros'

const cadastros = useCadastrosStore()

const filtros = reactive({
  data_inicio: '',
  data_fim: '',
  produto_id: '',
})

const agrupamentoSerie = ref('mes')
const agrupamentoComparativo = ref('produto')
const metricaSerie = ref('volume_produzido')
const metricaComparativo = ref('custo_unitario_medio')

const indicadores = ref(null)
const serie = ref([])
const comparativo = ref([])
const carregando = ref(false)
const erro = ref('')

/**
 * Métricas disponíveis nos gráficos. Deixar o gestor escolher vale mais que
 * fixar uma: a mesma tela responde "quanto produzimos", "como está o
 * rendimento" e "o custo subiu?".
 */
const metricas = {
  volume_produzido: { rotulo: 'Volume produzido', formatador: (v) => formatarQuantidade(v), cor: cores.verde },
  consumo_materia_prima: { rotulo: 'Consumo de matéria-prima', formatador: (v) => formatarQuantidade(v), cor: cores.azul },
  rendimento_pct: { rotulo: 'Rendimento', formatador: (v) => formatarPercentual(v), cor: cores.verde },
  desperdicio_pct: { rotulo: 'Desperdício', formatador: (v) => formatarPercentual(v), cor: cores.laranja },
  custo_materia_prima: { rotulo: 'Custo de matéria-prima', formatador: (v) => formatarMoeda(v), cor: cores.azul },
  custo_unitario_medio: { rotulo: 'Custo de MP por unidade', formatador: (v) => formatarMoeda(v), cor: cores.laranja },
}

const opcoesMetrica = Object.entries(metricas).map(([valor, m]) => ({ valor, rotulo: m.rotulo }))

const opcoesAgrupamentoSerie = [
  { valor: 'dia', rotulo: 'Por dia' },
  { valor: 'semana', rotulo: 'Por semana' },
  { valor: 'mes', rotulo: 'Por mês' },
]

const opcoesAgrupamentoComparativo = [
  { valor: 'produto', rotulo: 'Por produto' },
  { valor: 'lote', rotulo: 'Por lote' },
  { valor: 'materia_prima', rotulo: 'Por matéria-prima' },
]

const unidade = computed(() => indicadores.value?.unidade_medida ?? '')
const misturaUnidades = computed(() => (indicadores.value?.unidades_distintas ?? 0) > 1)

const metricaSerieAtual = computed(() => metricas[metricaSerie.value])
const metricaComparativoAtual = computed(() => metricas[metricaComparativo.value])

const rotulosSerie = computed(() =>
  serie.value.map((ponto) =>
    agrupamentoSerie.value === 'mes'
      ? formatarData(ponto.periodo).slice(3) // mm/aaaa
      : formatarData(ponto.periodo),
  ),
)

const dadosSerie = computed(() =>
  serie.value.map((ponto) => {
    const valor = ponto[metricaSerie.value]
    return valor === null ? null : Number(valor)
  }),
)

/**
 * Rendimento e custo unitário não se aplicam ao agrupamento por
 * matéria-prima: uma matéria-prima atravessa vários lotes e não produz nada
 * sozinha. A API devolve null e aqui as opções somem, em vez de exibir um
 * gráfico vazio sem explicação.
 */
const opcoesMetricaComparativo = computed(() => {
  if (agrupamentoComparativo.value !== 'materia_prima') return opcoesMetrica
  return opcoesMetrica.filter((o) =>
    ['consumo_materia_prima', 'custo_materia_prima'].includes(o.valor),
  )
})

watch(agrupamentoComparativo, () => {
  const permitidas = opcoesMetricaComparativo.value.map((o) => o.valor)
  if (!permitidas.includes(metricaComparativo.value)) {
    metricaComparativo.value = permitidas[0]
  }
})

const rotulosComparativo = computed(() => comparativo.value.map((item) => item.rotulo))
const dadosComparativo = computed(() =>
  comparativo.value.map((item) => {
    const valor = item[metricaComparativo.value]
    return valor === null ? null : Number(valor)
  }),
)

const parametros = computed(() => ({
  data_inicio: filtros.data_inicio || undefined,
  data_fim: filtros.data_fim || undefined,
  produto_id: filtros.produto_id || undefined,
}))

const baixando = ref('')

async function baixarRelatorio(tipo) {
  baixando.value = tipo
  erro.value = ''
  try {
    await painelApi.baixarCsv(tipo, parametros.value)
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível gerar o relatório.')
  } finally {
    baixando.value = ''
  }
}

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const [resIndicadores, resSerie, resComparativo] = await Promise.all([
      painelApi.indicadores(parametros.value),
      painelApi.series({ ...parametros.value, agrupar_por: agrupamentoSerie.value }),
      painelApi.comparativo({ ...parametros.value, agrupar_por: agrupamentoComparativo.value }),
    ])

    indicadores.value = resIndicadores.data
    serie.value = resSerie.data
    comparativo.value = resComparativo.data
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar os indicadores.')
  } finally {
    carregando.value = false
  }
}

let debounce
watch(
  () => [filtros.data_inicio, filtros.data_fim, filtros.produto_id],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(carregar, 350)
  },
)

watch(agrupamentoSerie, async () => {
  const resposta = await painelApi.series({
    ...parametros.value,
    agrupar_por: agrupamentoSerie.value,
  })
  serie.value = resposta.data
})

watch(agrupamentoComparativo, async () => {
  const resposta = await painelApi.comparativo({
    ...parametros.value,
    agrupar_por: agrupamentoComparativo.value,
  })
  comparativo.value = resposta.data
})

function limparFiltros() {
  Object.assign(filtros, { data_inicio: '', data_fim: '', produto_id: '' })
}

onMounted(() => {
  cadastros.carregar()
  carregar()
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Painel gerencial</h1>
      <p class="texto-secundario">
        Os seis indicadores consolidados automaticamente a partir dos lotes registrados. Nenhum
        valor desta tela foi digitado.
      </p>
    </header>

    <!-- ================================================== Filtros -->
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
    <p v-if="carregando && !indicadores" class="texto-secundario">Carregando indicadores…</p>

    <template v-if="indicadores">
      <p v-if="misturaUnidades" class="alerta alerta--atencao">
        O recorte selecionado reúne produtos medidos em unidades diferentes
        ({{ indicadores.unidades_distintas }} unidades). O volume somado e o rendimento perdem
        significado físico assim — filtre por um produto para uma leitura confiável.
      </p>

      <!-- ============================== Os 6 indicadores -->
      <div class="indicadores">
        <article class="cartao-indicador">
          <span class="cartao-indicador__ordem">1</span>
          <span class="cartao-indicador__rotulo">Volume produzido</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarQuantidade(indicadores.volume_produzido, unidade) }}
          </strong>
          <span class="cartao-indicador__nota">
            em {{ indicadores.quantidade_lotes }} lote(s)
          </span>
        </article>

        <article class="cartao-indicador">
          <span class="cartao-indicador__ordem">2</span>
          <span class="cartao-indicador__rotulo">Consumo de matéria-prima</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarQuantidade(indicadores.consumo_materia_prima) }}
          </strong>
          <span class="cartao-indicador__nota">soma de todas as matérias-primas</span>
        </article>

        <article class="cartao-indicador cartao-indicador--destaque">
          <span class="cartao-indicador__ordem">3</span>
          <span class="cartao-indicador__rotulo">Rendimento</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarPercentual(indicadores.rendimento_pct) }}
          </strong>
          <span class="cartao-indicador__nota">
            sobre {{ formatarQuantidade(indicadores.materia_prima_principal) }} de matéria-prima
            principal
          </span>
        </article>

        <article class="cartao-indicador">
          <span class="cartao-indicador__ordem">4</span>
          <span class="cartao-indicador__rotulo">Desperdício</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarPercentual(indicadores.desperdicio_pct) }}
          </strong>
          <span class="cartao-indicador__nota">complementar do rendimento</span>
        </article>

        <article class="cartao-indicador">
          <span class="cartao-indicador__ordem">5</span>
          <span class="cartao-indicador__rotulo">Custo de matéria-prima</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarMoeda(indicadores.custo_materia_prima) }}
          </strong>
          <span class="cartao-indicador__nota">quantidade consumida × preço pago</span>
        </article>

        <article class="cartao-indicador cartao-indicador--destaque">
          <span class="cartao-indicador__ordem">6</span>
          <span class="cartao-indicador__rotulo">
            Custo de MP{{ unidade ? ` por ${unidade}` : ' por unidade' }}
          </span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarMoeda(indicadores.custo_unitario_medio) }}
          </strong>
          <span class="cartao-indicador__nota">ponderado pela produção de cada lote</span>
        </article>
      </div>

      <!-- ============================== Evolução no tempo -->
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="secao__topo">
            <div class="pilha">
              <h2>Evolução no tempo</h2>
              <p class="texto-secundario">{{ metricaSerieAtual.rotulo }} ao longo do período.</p>
            </div>
            <div class="controles">
              <CampoSelecao v-model="metricaSerie" rotulo="Indicador" :opcoes="opcoesMetrica" />
              <CampoSelecao
                v-model="agrupamentoSerie"
                rotulo="Agrupar"
                :opcoes="opcoesAgrupamentoSerie"
              />
            </div>
          </div>

          <p v-if="!serie.length" class="estado">Nenhum lote no período selecionado.</p>
          <GraficoLinha
            v-else
            :rotulos="rotulosSerie"
            :dados="dadosSerie"
            :titulo="metricaSerieAtual.rotulo"
            :formatador="metricaSerieAtual.formatador"
            :cor="metricaSerieAtual.cor"
          />
        </div>
      </div>

      <!-- ============================== Comparativo -->
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="secao__topo">
            <div class="pilha">
              <h2>Comparativo</h2>
              <p class="texto-secundario">
                {{ metricaComparativoAtual.rotulo }}
                {{ opcoesAgrupamentoComparativo.find((o) => o.valor === agrupamentoComparativo)?.rotulo.toLowerCase() }}.
              </p>
            </div>
            <div class="controles">
              <CampoSelecao
                v-model="metricaComparativo"
                rotulo="Indicador"
                :opcoes="opcoesMetricaComparativo"
              />
              <CampoSelecao
                v-model="agrupamentoComparativo"
                rotulo="Agrupar"
                :opcoes="opcoesAgrupamentoComparativo"
              />
            </div>
          </div>

          <p v-if="agrupamentoComparativo === 'materia_prima'" class="texto-secundario">
            Rendimento e custo unitário não se aplicam a este agrupamento: uma matéria-prima
            atravessa vários lotes e não produz nada sozinha.
          </p>

          <p v-if="!comparativo.length" class="estado">Nenhum dado para este agrupamento.</p>
          <GraficoBarras
            v-else
            :rotulos="rotulosComparativo"
            :dados="dadosComparativo"
            :titulo="metricaComparativoAtual.rotulo"
            :formatador="metricaComparativoAtual.formatador"
            :cor="metricaComparativoAtual.cor"
            horizontal
          />
        </div>
      </div>

      <!-- ============================== Relatórios -->
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Relatórios</h2>
            <p class="texto-secundario">
              Exporta o recorte atual em CSV, pronto para abrir no Excel.
            </p>
          </div>
          <div class="relatorios">
            <button
              class="botao botao--secundario"
              type="button"
              :disabled="baixando === 'producao'"
              @click="baixarRelatorio('producao')"
            >
              {{ baixando === 'producao' ? 'Gerando…' : 'Baixar relatório de produção' }}
            </button>
            <button
              class="botao botao--secundario"
              type="button"
              :disabled="baixando === 'custos'"
              @click="baixarRelatorio('custos')"
            >
              {{ baixando === 'custos' ? 'Gerando…' : 'Baixar relatório de custos' }}
            </button>
          </div>
        </div>
      </div>
    </template>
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

.indicadores {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
  gap: 1rem;
}

.cartao-indicador {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding: 1.1rem 1.25rem;
  background: var(--branco);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  box-shadow: var(--sombra);
}

.cartao-indicador--destaque {
  border-color: var(--verde-500);
  border-width: 2px;
  background: var(--verde-100);
}

/* Numeração 1–6: deixa explícito que são exatamente os seis da especificação */
.cartao-indicador__ordem {
  position: absolute;
  top: 0.75rem;
  right: 0.9rem;
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--cinza-300);
}

.cartao-indicador--destaque .cartao-indicador__ordem {
  color: #a9d6bb;
}

.cartao-indicador__rotulo {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--cinza-500);
  padding-right: 1.2rem;
}

.cartao-indicador__valor {
  font-size: 1.6rem;
  font-weight: 700;
  color: var(--verde-900);
  line-height: 1.15;
}

.cartao-indicador__nota {
  font-size: 0.75rem;
  color: var(--cinza-500);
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

.estado {
  padding: 3rem 1rem;
  text-align: center;
  color: var(--cinza-500);
}

.relatorios {
  display: flex;
  gap: 0.75rem;
  flex-wrap: wrap;
}

.relatorios .botao {
  text-decoration: none;
}

@media (max-width: 860px) {
  .filtros {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filtros__limpar {
    grid-column: 1 / -1;
  }

  .controles {
    width: 100%;
  }
}

@media (max-width: 560px) {
  .filtros {
    grid-template-columns: 1fr;
  }

  .relatorios .botao {
    width: 100%;
  }
}
</style>
