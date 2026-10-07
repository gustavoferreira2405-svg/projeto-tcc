<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

import { mensagemDeErro } from '@/api/http'
import { painelApi } from '@/api/painel'
import GraficoBarras from '@/components/charts/GraficoBarras.vue'
import GraficoLinha from '@/components/charts/GraficoLinha.vue'
import { cores } from '@/components/charts/chartjs'
import PrimeirosPassos from '@/components/conta/PrimeirosPassos.vue'
import ListaDeAlertas from '@/components/estoque/ListaDeAlertas.vue'
import MenuExportar from '@/components/painel/MenuExportar.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import SeletorDeAbas from '@/components/ui/SeletorDeAbas.vue'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { mensagemDeErroEmArquivo, salvarArquivo } from '@/composables/useDownload'
import { LIMITES } from '@/limites'
import { useAlertasStore } from '@/stores/alertas'
import { useCadastrosStore } from '@/stores/cadastros'

const cadastros = useCadastrosStore()
const alertas = useAlertasStore()
const route = useRoute()

const LIMITE_DE_ALERTAS = 3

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
const mostrarComoCalcula = ref(false)
const grafico = ref('serie')

const abasDeGrafico = [
  { valor: 'serie', rotulo: 'Evolução no tempo' },
  { valor: 'comparativo', rotulo: 'Comparativo' },
]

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

const semFiltro = computed(() => !filtros.data_inicio && !filtros.data_fim && !filtros.produto_id)
const mostrarPrimeirosPassos = computed(
  () =>
    Boolean(route.query.bemvindo) ||
    (indicadores.value !== null && Number(indicadores.value.quantidade_lotes) === 0 && semFiltro.value),
)

const larguraDoRendimento = computed(() => {
  const pct = indicadores.value?.rendimento_pct
  if (pct === null || pct === undefined) return '0%'
  return `${Math.min(100, Math.max(0, Number(pct)))}%`
})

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

const exportacoes = [
  {
    chave: 'resumo',
    rotulo: 'Resumo do período',
    formato: 'PDF',
    descricao: 'Indicadores, comparação por produto e lista de lotes, pronto para imprimir.',
    caminho: '/relatorios/periodo/pdf',
    nomePadrao: 'resumo-da-producao.pdf',
  },
  {
    chave: 'producao',
    rotulo: 'Produção por lote',
    formato: 'CSV',
    descricao: 'Rendimento e desperdício de cada lote, para abrir no Excel.',
    caminho: '/relatorios/producao',
    extras: { formato: 'csv' },
    nomePadrao: 'relatorio-producao.csv',
  },
  {
    chave: 'custos',
    rotulo: 'Custo por lote',
    formato: 'CSV',
    descricao: 'Custo de matéria-prima de cada lote, para abrir no Excel.',
    caminho: '/relatorios/custos',
    extras: { formato: 'csv' },
    nomePadrao: 'relatorio-custos.csv',
  },
]

const exportando = ref('')

async function exportar(opcao) {
  exportando.value = opcao.chave
  erro.value = ''
  try {
    const arquivo = await painelApi.arquivo(
      opcao.caminho,
      { ...parametros.value, ...opcao.extras },
      opcao.nomePadrao,
    )
    salvarArquivo(arquivo.conteudo, arquivo.nome)
  } catch (e) {
    erro.value = await mensagemDeErroEmArquivo(e, 'Não foi possível gerar o arquivo agora.')
  } finally {
    exportando.value = ''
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
    <PrimeirosPassos v-if="mostrarPrimeirosPassos" />
    <section v-if="alertas.total" class="cartao atencao" aria-labelledby="painel-atencao">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="atencao__topo">
          <h2 id="painel-atencao">Precisa de atenção ({{ alertas.total }})</h2>
          <RouterLink class="botao-link" :to="{ name: 'estoque' }">
            {{ alertas.total > LIMITE_DE_ALERTAS ? `Ver todos os ${alertas.total} no estoque` : 'Abrir o estoque' }}
          </RouterLink>
        </div>
        <ListaDeAlertas :itens="alertas.itens" :limite="LIMITE_DE_ALERTAS" />
      </div>
    </section>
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
            class="filtros__produto"
            rotulo="Produto"
            placeholder="Todos"
            :opcoes="cadastros.produtosParaSelecao"
          />
          <button class="botao botao--secundario filtros__limpar" type="button" @click="limparFiltros">
            Limpar
          </button>
          <MenuExportar
            class="filtros__exportar"
            :opcoes="exportacoes"
            :ocupado="exportando"
            @escolher="exportar"
          />
        </div>
      </div>
    </div>
    <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
    <p v-if="carregando && !indicadores" class="texto-secundario">Carregando indicadores…</p>
    <template v-if="indicadores">
      <p v-if="misturaUnidades" class="alerta alerta--atencao">
        O recorte selecionado reúne produtos medidos em unidades diferentes
        ({{ indicadores.unidades_distintas }} unidades). O volume somado e o rendimento perdem
        significado físico assim. Filtre por um produto para uma leitura confiável.
      </p>
      <div class="indicadores">
        <article class="cartao-indicador">
          <span class="cartao-indicador__rotulo">Volume produzido</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarQuantidade(indicadores.volume_produzido, unidade) }}
          </strong>
          <span class="cartao-indicador__nota">
            em {{ indicadores.quantidade_lotes }} lote(s)
          </span>
        </article>

        <article class="cartao-indicador">
          <span class="cartao-indicador__rotulo">Rendimento</span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarPercentual(indicadores.rendimento_pct) }}
          </strong>
          <div v-if="indicadores.rendimento_pct !== null" class="barra" role="presentation">
            <span class="barra__preenchida" :style="{ width: larguraDoRendimento }" />
          </div>
          <span class="cartao-indicador__nota">
            {{ formatarPercentual(indicadores.desperdicio_pct) }} de perda no processo
          </span>
        </article>

        <article class="cartao-indicador">
          <span class="cartao-indicador__rotulo">
            Custo de MP{{ unidade ? ` por ${unidade}` : ' por unidade' }}
          </span>
          <strong class="cartao-indicador__valor numero">
            {{ formatarMoeda(indicadores.custo_unitario_medio) }}
          </strong>
          <span class="cartao-indicador__nota">ponderado pela produção de cada lote</span>
        </article>
      </div>

      <div class="cartao">
        <div class="cartao__corpo">
          <dl class="secundarios">
            <div class="secundarios__item">
              <dt>Consumo de matéria-prima</dt>
              <dd class="numero">{{ formatarQuantidade(indicadores.consumo_materia_prima) }}</dd>
            </div>
            <div class="secundarios__item">
              <dt>Desperdício</dt>
              <dd class="numero">{{ formatarPercentual(indicadores.desperdicio_pct) }}</dd>
            </div>
            <div class="secundarios__item">
              <dt>Custo de matéria-prima</dt>
              <dd class="numero">{{ formatarMoeda(indicadores.custo_materia_prima) }}</dd>
            </div>
          </dl>
          <button
            class="botao-link secundarios__alternar"
            type="button"
            :aria-expanded="mostrarComoCalcula"
            @click="mostrarComoCalcula = !mostrarComoCalcula"
          >
            {{ mostrarComoCalcula ? 'Ocultar' : 'Como cada número é calculado' }}
          </button>
          <ul v-if="mostrarComoCalcula" class="explicacoes">
            <li>
              <strong>Volume produzido.</strong> Soma da quantidade de todos os lotes do período.
            </li>
            <li>
              <strong>Consumo de matéria-prima.</strong> Soma de tudo que os lotes consumiram,
              incluindo insumos e embalagem.
            </li>
            <li>
              <strong>Rendimento.</strong> Volume produzido dividido pela matéria-prima principal,
              que no período foi
              {{ formatarQuantidade(indicadores.materia_prima_principal) }}. Insumos e embalagem
              ficam de fora: somá-los daria um denominador sem sentido físico.
            </li>
            <li><strong>Desperdício.</strong> O que falta para o rendimento chegar a 100%.</li>
            <li>
              <strong>Custo de matéria-prima.</strong> Quantidade consumida vezes o preço pago na
              entrega de cada lote.
            </li>
            <li>
              <strong>Custo por unidade.</strong> Custo total dividido pelo volume total, e não a
              média dos custos de cada lote: um lote de 10 kg não pode pesar igual a um de 500 kg.
            </li>
          </ul>
        </div>
      </div>
      <div class="cartao">
        <div class="cartao__corpo">
          <SeletorDeAbas v-model="grafico" :abas="abasDeGrafico" rotulo="Tipo de gráfico">
          <div class="secao__topo">
            <div class="pilha">
              <p class="texto-secundario">
                <template v-if="grafico === 'serie'">
                  {{ metricaSerieAtual.rotulo }} ao longo do período.
                </template>
                <template v-else>
                  {{ metricaComparativoAtual.rotulo }}
                  {{ opcoesAgrupamentoComparativo.find((o) => o.valor === agrupamentoComparativo)?.rotulo.toLowerCase() }}.
                </template>
              </p>
            </div>
            <div v-if="grafico === 'serie'" class="controles">
              <CampoSelecao v-model="metricaSerie" rotulo="Indicador" :opcoes="opcoesMetrica" />
              <CampoSelecao
                v-model="agrupamentoSerie"
                rotulo="Agrupar"
                :opcoes="opcoesAgrupamentoSerie"
              />
            </div>
            <div v-else class="controles">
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

          <template v-if="grafico === 'serie'">
            <p v-if="!serie.length" class="estado">Nenhum lote no período selecionado.</p>
            <GraficoLinha
              v-else
              :rotulos="rotulosSerie"
              :dados="dadosSerie"
              :titulo="metricaSerieAtual.rotulo"
              :formatador="metricaSerieAtual.formatador"
              :cor="metricaSerieAtual.cor"
            />
          </template>

          <template v-else>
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
          </template>
          </SeletorDeAbas>
        </div>
      </div>
    </template>
  </section>
</template>
<style scoped>
.filtros {
  display: grid;
  grid-template-columns: 160px 160px minmax(0, 1fr) auto auto;
  gap: 1rem;
  align-items: end;
}

.filtros__limpar {
  min-height: var(--alvo);
}

.atencao {
  border: 2px solid var(--laranja-600);
  background: var(--laranja-100);
}

.atencao__topo {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem 1rem;
}

.indicadores {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem;
}

.cartao-indicador {
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  padding: 1.6rem 1.5rem;
  background: var(--branco);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  box-shadow: var(--sombra);
}

.cartao-indicador__rotulo {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.cartao-indicador__valor {
  font-size: var(--tipo-destaque);
  font-weight: 700;
  color: var(--verde-900);
  line-height: 1.1;
  letter-spacing: -0.02em;
}

.cartao-indicador__nota {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.secundarios {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 1rem 1.5rem;
  margin: 0;
}

.secundarios__item {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.secundarios dt {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.secundarios dd {
  margin: 0;
  font-size: var(--tipo-subtitulo);
  font-weight: 600;
  color: var(--cinza-900);
}

.secundarios__alternar {
  margin-top: 1.1rem;
  font-size: var(--tipo-rotulo);
}

.explicacoes {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  margin: 0.9rem 0 0;
  padding: 0.9rem 0 0;
  border-top: 1px solid var(--cinza-100);
  list-style: none;
  font-size: var(--tipo-rotulo);
  color: var(--cinza-700);
}

.explicacoes strong {
  color: var(--cinza-900);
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

@media (max-width: 860px) {
  .filtros {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filtros__produto {
    grid-column: 1 / -1;
  }

  .controles {
    width: 100%;
  }

  .indicadores {
    grid-template-columns: 1fr;
  }

  .secundarios {
    grid-template-columns: 1fr 1fr;
  }
}

@media (max-width: 560px) {
  .filtros {
    grid-template-columns: 1fr;
  }

  .secundarios {
    grid-template-columns: 1fr;
  }
}
</style>
