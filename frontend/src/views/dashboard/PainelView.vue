<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute } from 'vue-router'

import { buscarProdutos } from '@/api/busca'
import { mensagemDeErro } from '@/api/http'
import { painelApi } from '@/api/painel'
import GraficoBarras from '@/components/charts/GraficoBarras.vue'
import GraficoLinha from '@/components/charts/GraficoLinha.vue'
import PrimeirosPassos from '@/components/conta/PrimeirosPassos.vue'
import ListaDeAlertas from '@/components/estoque/ListaDeAlertas.vue'
import AvisoSemDestaque from '@/components/painel/AvisoSemDestaque.vue'
import MenuExportar from '@/components/painel/MenuExportar.vue'
import {
  avisoDoCorte,
  complementosDeDestaque,
  linhaDosOutros,
  marcaDoItem,
  regraDoComparativo,
} from '@/components/painel/textosDoComparativo'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import SeletorDeAbas from '@/components/ui/SeletorDeAbas.vue'
import {
  descreverPeriodo,
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { mensagemDeErroEmArquivo, salvarArquivo } from '@/composables/useDownload'
import { EM_DESTAQUE, OPCOES_FIXAS_DE_PRODUTO, parametrosDoProduto } from '@/composables/useFiltroDeProduto'
import { LIMITES } from '@/limites'
import { useAlertasStore } from '@/stores/alertas'

const produtosDoFiltro = buscarProdutos()
const produtoEscolhido = ref(null)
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
const destaques = ref(null)
const serie = ref([])
const comparativo = ref(null)
const carregando = ref(false)
const erro = ref('')
const mostrarComoCalcula = ref(false)
const grafico = ref('serie')

const abasDeGrafico = [
  { valor: 'serie', rotulo: 'Evolução no tempo' },
  { valor: 'comparativo', rotulo: 'Comparativo' },
]

const metricas = {
  volume_produzido: { rotulo: 'Volume produzido', formatador: (v) => formatarQuantidade(v) },
  consumo_materia_prima: { rotulo: 'Consumo de matéria-prima', formatador: (v) => formatarQuantidade(v) },
  rendimento_pct: { rotulo: 'Rendimento', formatador: (v) => formatarPercentual(v) },
  desperdicio_pct: { rotulo: 'Desperdício', formatador: (v) => formatarPercentual(v) },
  custo_materia_prima: { rotulo: 'Custo de matéria-prima', formatador: (v) => formatarMoeda(v) },
  custo_unitario_medio: { rotulo: 'Custo por unidade', formatador: (v) => formatarMoeda(v) },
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

const filtrosAtivos = computed(
  () => [filtros.data_inicio, filtros.data_fim, filtros.produto_id].filter(Boolean).length,
)

const mesEAno = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' })

function mesDe(periodo) {
  const [ano, mes] = String(periodo).slice(0, 10).split('-').map(Number)
  return mesEAno.format(new Date(ano, mes - 1, 1))
}

const periodo = computed(() => {
  if (filtros.data_inicio || filtros.data_fim) {
    const texto = descreverPeriodo(filtros.data_inicio, filtros.data_fim)
    return texto.charAt(0).toUpperCase() + texto.slice(1)
  }
  if (!serie.value.length) return 'Todo o histórico'
  const primeiro = mesDe(serie.value[0].periodo)
  const ultimo = mesDe(serie.value[serie.value.length - 1].periodo)
  return primeiro === ultimo ? `Todo o histórico, ${primeiro}` : `Todo o histórico, de ${primeiro} a ${ultimo}`
})

const produtoFiltrado = computed(() => {
  if (filtros.produto_id === EM_DESTAQUE) return 'os produtos em destaque'
  return filtros.produto_id && produtoEscolhido.value && String(produtoEscolhido.value.valor) === String(filtros.produto_id)
    ? produtoEscolhido.value.rotulo
    : ''
})
const semDestaques = computed(() => filtros.produto_id === EM_DESTAQUE && destaques.value?.em_uso === 0)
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

const itensDoComparativo = computed(() => comparativo.value?.data ?? [])
const rotulosComparativo = computed(() => itensDoComparativo.value.map((item) => item.rotulo))
const marcasComparativo = computed(() => itensDoComparativo.value.map(marcaDoItem))
const complementosComparativo = computed(() => complementosDeDestaque(itensDoComparativo.value))
const dadosComparativo = computed(() =>
  itensDoComparativo.value.map((item) => {
    const valor = item[metricaComparativo.value]
    return valor === null ? null : Number(valor)
  }),
)
const avisoDoComparativo = computed(() => avisoDoCorte(comparativo.value))
const regraDoComparativoAtual = computed(() =>
  comparativo.value
    ? regraDoComparativo(comparativo.value, metricas[comparativo.value.ordenar_por]?.rotulo ?? '')
    : '',
)
const outrosDoComparativo = computed(() =>
  linhaDosOutros(comparativo.value, metricaComparativo.value, metricaComparativoAtual.value.formatador),
)

const parametros = computed(() => ({
  data_inicio: filtros.data_inicio || undefined,
  data_fim: filtros.data_fim || undefined,
  ...parametrosDoProduto(filtros.produto_id),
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

let pedidoDoComparativo = 0

async function carregarComparativo() {
  const pedido = ++pedidoDoComparativo
  try {
    const resposta = await painelApi.comparativo({
      ...parametros.value,
      agrupar_por: agrupamentoComparativo.value,
      ordenar_por: metricaComparativo.value,
    })
    if (pedido === pedidoDoComparativo) comparativo.value = resposta
  } catch (e) {
    if (pedido === pedidoDoComparativo) erro.value = mensagemDeErro(e, 'Não foi possível carregar o comparativo.')
  }
}

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const [resIndicadores, resSerie] = await Promise.all([
      painelApi.indicadores(parametros.value),
      painelApi.series({ ...parametros.value, agrupar_por: agrupamentoSerie.value }),
      carregarComparativo(),
    ])

    indicadores.value = resIndicadores.data
    destaques.value = resIndicadores.destaques ?? null
    serie.value = resSerie.data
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

watch([agrupamentoComparativo, metricaComparativo], carregarComparativo)

function limparFiltros() {
  Object.assign(filtros, { data_inicio: '', data_fim: '', produto_id: '' })
}

onMounted(carregar)
</script>
<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Painel gerencial</h1>
        <p class="texto-secundario">
          {{ periodo }}<template v-if="produtoFiltrado">, só {{ produtoFiltrado }}</template>.
        </p>
        <ComoFunciona topico="ler-painel">
          <p>
            Todos os números são calculados a partir dos lotes de produção registrados no período.
            Nenhum valor desta tela é digitado: para mudar um número, corrija o lote que deu origem
            a ele.
          </p>
          <p>O detalhe de cada cálculo fica em "Como cada número é calculado", logo abaixo dos números.</p>
        </ComoFunciona>
      </div>
      <MenuExportar
        class="cabecalho__exportar"
        :opcoes="exportacoes"
        :ocupado="exportando"
        @escolher="exportar"
      />
    </header>
    <PrimeirosPassos v-if="mostrarPrimeirosPassos" />
    <BarraFiltros :ativos="filtrosAtivos" :pode-limpar="!semFiltro" @limpar="limparFiltros">
      <CampoTexto
        v-model="filtros.data_inicio"
        rotulo="Produzidos de"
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
        @escolher="produtoEscolhido = $event"
      />
    </BarraFiltros>
    <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
    <AvisoSemDestaque v-if="semDestaques" />
    <EstadoCarregando v-if="carregando && !indicadores" forma="regua" rotulo="Calculando os números do período…" />
    <template v-if="indicadores && !semDestaques">
      <p v-if="misturaUnidades" class="alerta alerta--atencao">
        <strong class="alerta__rotulo">Atenção.</strong>
        O recorte selecionado reúne produtos medidos em unidades diferentes
        ({{ indicadores.unidades_distintas }} unidades). O volume somado e o rendimento perdem
        significado físico assim. Filtre por um produto para uma leitura confiável.
      </p>
      <section class="regua" aria-label="Indicadores do período">
        <dl class="regua__linha regua__linha--principal">
          <div class="regua__item">
            <dt>Volume produzido</dt>
            <dd class="regua__valor regua__valor--destaque numero">
              {{ formatarQuantidade(indicadores.volume_produzido, unidade) }}
            </dd>
            <dd class="regua__nota">
              em {{ indicadores.quantidade_lotes }}
              {{ Number(indicadores.quantidade_lotes) === 1 ? 'lote' : 'lotes' }}
            </dd>
          </div>
          <div class="regua__item">
            <dt>Rendimento</dt>
            <dd class="regua__valor regua__valor--destaque numero">{{ formatarPercentual(indicadores.rendimento_pct) }}</dd>
            <dd v-if="indicadores.rendimento_pct !== null" class="barra" aria-hidden="true">
              <span class="barra__preenchida" :style="{ width: larguraDoRendimento }" />
            </dd>
            <dd class="regua__nota">
              {{ formatarPercentual(indicadores.desperdicio_pct) }} de perda no processo
            </dd>
          </div>
          <div class="regua__item">
            <dt>Custo de matéria-prima {{ unidade ? `por ${unidade}` : 'por unidade' }}</dt>
            <dd class="regua__valor regua__valor--destaque numero">{{ formatarMoeda(indicadores.custo_unitario_medio) }}</dd>
            <dd class="regua__nota">ponderado pela produção de cada lote</dd>
          </div>
        </dl>
        <dl class="regua__linha regua__linha--secundaria">
          <div class="regua__item">
            <dt>Consumo de matéria-prima</dt>
            <dd class="regua__secundario numero">{{ formatarQuantidade(indicadores.consumo_materia_prima) }}</dd>
            <dd class="regua__nota">soma de matéria-prima, insumos e embalagem</dd>
          </div>
          <div class="regua__item">
            <dt>Desperdício</dt>
            <dd class="regua__secundario numero">{{ formatarPercentual(indicadores.desperdicio_pct) }}</dd>
          </div>
          <div class="regua__item">
            <dt>Custo de matéria-prima</dt>
            <dd class="regua__secundario numero">{{ formatarMoeda(indicadores.custo_materia_prima) }}</dd>
          </div>
        </dl>
        <div class="regua__rodape">
          <button
            class="botao-link"
            type="button"
            :aria-expanded="mostrarComoCalcula"
            @click="mostrarComoCalcula = !mostrarComoCalcula"
          >
            {{ mostrarComoCalcula ? 'Ocultar' : 'Como cada número é calculado' }}
          </button>
          <ul v-if="mostrarComoCalcula" class="regua__explicacoes">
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
              <strong>Custo de matéria-prima.</strong> Quantidade consumida vezes o preço pago no
              recebimento de cada lote.
            </li>
            <li>
              <strong>Custo por unidade.</strong> Custo total dividido pelo volume total, e não a
              média dos custos de cada lote: um lote de 10 kg não pode pesar igual a um de 500 kg.
            </li>
          </ul>
        </div>
      </section>
    </template>
    <section v-if="alertas.total" class="quadro-atencao pilha pilha--sm" aria-labelledby="painel-atencao">
      <div class="secao-cab">
        <h2 id="painel-atencao" class="quadro-atencao__titulo">Precisa de atenção</h2>
        <RouterLink class="botao-link" :to="{ name: 'estoque' }">
          {{ alertas.total > LIMITE_DE_ALERTAS ? `Ver todos os ${alertas.total} no estoque` : 'Abrir o estoque' }}
        </RouterLink>
      </div>
      <ListaDeAlertas :itens="alertas.itens" :limite="LIMITE_DE_ALERTAS" />
    </section>
    <div v-if="indicadores && !semDestaques" class="cartao">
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
          />
        </template>

        <template v-else>
          <p v-if="agrupamentoComparativo === 'materia_prima'" class="texto-secundario">
            Rendimento e custo unitário não se aplicam a este agrupamento: uma matéria-prima
            atravessa vários lotes e não produz nada sozinha.
          </p>
          <p v-if="avisoDoComparativo" class="alerta alerta--info aviso-do-corte">{{ avisoDoComparativo }}.</p>
          <p v-if="!itensDoComparativo.length" class="estado">Nenhum dado para este agrupamento.</p>
          <GraficoBarras
            v-else
            :rotulos="rotulosComparativo"
            :dados="dadosComparativo"
            :titulo="metricaComparativoAtual.rotulo"
            :formatador="metricaComparativoAtual.formatador"
            :aviso="avisoDoComparativo"
            :linha-final="outrosDoComparativo"
            :marcas="marcasComparativo"
            :complementos="complementosComparativo"
            horizontal
          >
            <template v-if="regraDoComparativoAtual" #default>
              <p class="texto-secundario regra-do-comparativo">{{ regraDoComparativoAtual }}</p>
            </template>
          </GraficoBarras>
        </template>
        </SeletorDeAbas>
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

.regua__linha--principal .regua__item {
  padding-block: var(--espaco-5);
}

.regua__secundario {
  font-size: var(--tipo-subtitulo);
  font-weight: 650;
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

.regra-do-comparativo {
  font-size: var(--tipo-compacto);
}

.estado {
  padding: 3rem 1rem;
  text-align: center;
  color: var(--cinza-500);
}

@media (max-width: 860px) {
  .controles {
    width: 100%;
  }

  .regua__linha--principal .regua__item {
    padding-block: var(--espaco-4);
  }
}

@media (max-width: 560px) {
  .controles {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
