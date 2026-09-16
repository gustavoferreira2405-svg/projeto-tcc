<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { estoqueApi } from '@/api/estoque'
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

/*
  Alertas de estoque e validade. Não dependem do recorte de datas do painel —
  estoque baixo hoje é estoque baixo independente do período consultado —
  por isso carregam uma vez e ficam fora do carregar().
*/
const alertas = ref(null)

/*
  Os dois tipos de alerta viram uma lista só de fichas curtas: nome e o número
  que importa. O detalhe (numero do lote, valor do minimo) fica no title e na
  tela de Estoque — no painel ele so competia com os indicadores.
*/
const fichasDeAlerta = computed(() => {
  if (!alertas.value) return []

  const abaixoDoMinimo = alertas.value.abaixo_do_minimo.map((item) => ({
    chave: `minimo-${item.materia_prima_id}`,
    tipo: 'critico',
    nome: item.nome,
    valor: formatarQuantidade(item.saldo, item.unidade_medida),
    detalhe: `Estoque mínimo: ${formatarQuantidade(item.estoque_minimo, item.unidade_medida)}`,
  }))

  const vencendo = alertas.value.vencendo.map((lote) => ({
    chave: `validade-${lote.recebimento_id}`,
    tipo: 'aviso',
    nome: lote.materia_prima.nome,
    valor: `${lote.dias_para_vencer} d`,
    detalhe: `Lote ${lote.numero_lote} · vence em ${lote.dias_para_vencer} dia(s)`,
  }))

  return [...abaixoDoMinimo, ...vencendo]
})

/*
  A faixa assume a cor do alerta mais grave que ela contém: falta de material
  para a produção pesa mais que um lote que ainda vai vencer.
*/
const severidadeDosAlertas = computed(() =>
  alertas.value?.abaixo_do_minimo?.length ? 'critico' : 'aviso',
)

/* Largura da barra de rendimento: 0 a 100, sem estourar se o dado vier torto */
const rendimentoBarra = computed(() => {
  const valor = Number(indicadores.value?.rendimento_pct ?? 0)
  if (!Number.isFinite(valor)) return 0
  return Math.min(Math.max(valor, 0), 100)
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

async function carregarAlertas() {
  try {
    alertas.value = await estoqueApi.alertas()
  } catch {
    /* O painel continua útil sem os alertas: falha aqui não derruba a tela. */
    alertas.value = null
  }
}

onMounted(async () => {
  /* O painel só usa a lista de produtos, no filtro. */
  cadastros.carregarProdutos()
  /*
    Alertas só depois dos indicadores: o servidor de desenvolvimento atende uma
    requisição por vez, e os números são o que a tela precisa mostrar primeiro.
  */
  await carregar()
  carregarAlertas()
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
        significado físico assim. Filtre por um produto para uma leitura confiável.
      </p>
      <!--
        Os seis indicadores continuam todos na tela, mas por peso de decisão:
        custo unitário e rendimento são o que o gestor decide, e por isso ficam
        grandes. Desperdício vive dentro da barra de rendimento, já que é o
        complemento dele e não uma medida independente.
      -->
      <div class="destaques">
        <article class="heroi">
          <span class="heroi__ordem">6</span>
          <span class="heroi__rotulo">
            Custo de MP{{ unidade ? ` por ${unidade}` : ' por unidade' }}
          </span>
          <strong class="heroi__valor numero">
            {{ formatarMoeda(indicadores.custo_unitario_medio) }}
          </strong>
          <span class="heroi__nota">ponderado pela produção de cada lote</span>
        </article>

        <article class="heroi">
          <span class="heroi__ordem">3</span>
          <span class="heroi__rotulo">Rendimento</span>
          <strong class="heroi__valor numero">
            {{ formatarPercentual(indicadores.rendimento_pct) }}
          </strong>

          <div
            v-if="indicadores.rendimento_pct !== null"
            class="barra"
            role="img"
            :aria-label="`Rendimento de ${formatarPercentual(indicadores.rendimento_pct)}, desperdício de ${formatarPercentual(indicadores.desperdicio_pct)}`"
          >
            <div class="barra__aproveitado" :style="{ width: `${rendimentoBarra}%` }"></div>
          </div>

          <div v-if="indicadores.rendimento_pct !== null" class="legenda">
            <span class="legenda__item">
              <span class="legenda__marca legenda__marca--verde" aria-hidden="true"></span>
              Virou produto {{ formatarPercentual(indicadores.rendimento_pct) }}
            </span>
            <span class="legenda__item">
              <span class="legenda__marca legenda__marca--perda" aria-hidden="true"></span>
              Perda de processo {{ formatarPercentual(indicadores.desperdicio_pct) }}
              <span class="legenda__ordem">4</span>
            </span>
          </div>

          <span class="heroi__nota">
            sobre {{ formatarQuantidade(indicadores.materia_prima_principal) }} de matéria-prima
            principal
          </span>
        </article>
      </div>

      <div class="secundarios">
        <article class="mini">
          <span class="mini__ordem">1</span>
          <span class="mini__rotulo">Volume produzido</span>
          <strong class="mini__valor numero">
            {{ formatarQuantidade(indicadores.volume_produzido, unidade) }}
          </strong>
          <span class="mini__nota">em {{ indicadores.quantidade_lotes }} lote(s)</span>
        </article>
        <article class="mini">
          <span class="mini__ordem">2</span>
          <span class="mini__rotulo">Consumo de matéria-prima</span>
          <strong class="mini__valor numero">
            {{ formatarQuantidade(indicadores.consumo_materia_prima) }}
          </strong>
          <span class="mini__nota">soma de todas as matérias-primas</span>
        </article>
        <article class="mini">
          <span class="mini__ordem">5</span>
          <span class="mini__rotulo">Custo de matéria-prima</span>
          <strong class="mini__valor numero">
            {{ formatarMoeda(indicadores.custo_materia_prima) }}
          </strong>
          <span class="mini__nota">quantidade consumida × preço pago</span>
        </article>
      </div>

      <!-- O que exige ação hoje: não depende do recorte de datas do painel -->
      <div
        v-if="alertas"
        class="faixa-alerta"
        :class="alertas.total ? `faixa-alerta--${severidadeDosAlertas}` : ''"
      >
        <div class="faixa-alerta__topo">
          <span class="faixa-alerta__titulo">Precisa de atenção</span>
          <span v-if="alertas.total" class="selo">{{ alertas.total }}</span>
          <span v-else class="faixa-alerta__ok">tudo em dia</span>
          <RouterLink v-if="alertas.total" class="faixa-alerta__link" :to="{ name: 'estoque' }">
            Ver no estoque
          </RouterLink>
        </div>

        <ul v-if="alertas.total" class="fichas">
          <li
            v-for="ficha in fichasDeAlerta"
            :key="ficha.chave"
            class="ficha"
            :class="`ficha--${ficha.tipo}`"
            :title="ficha.detalhe"
          >
            <span class="ficha__marca" aria-hidden="true"></span>
            <span class="ficha__nome">{{ ficha.nome }}</span>
            <span class="ficha__valor numero">{{ ficha.valor }}</span>
          </li>
        </ul>

        <p v-if="alertas.total" class="faixa-alerta__legenda">
          <span class="legenda__item">
            <span class="legenda__marca legenda__marca--critico" aria-hidden="true"></span>
            abaixo do mínimo
          </span>
          <span class="legenda__item">
            <span class="legenda__marca legenda__marca--aviso" aria-hidden="true"></span>
            vencendo em até {{ alertas.dias_para_alerta_de_validade }} dias
          </span>
        </p>
      </div>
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

/* --------------------------------------------- Indicadores em destaque */
.destaques {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem;
}

.heroi {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.4rem;
  padding: 1.5rem 1.6rem;
  background: var(--branco);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  box-shadow: var(--sombra);
}

.heroi__ordem {
  position: absolute;
  top: 1rem;
  right: 1.1rem;
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--cinza-300);
}

.heroi__rotulo {
  font-size: 0.8125rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--cinza-500);
  padding-right: 1.2rem;
}

.heroi__valor {
  font-size: 2.6rem;
  font-weight: 700;
  color: var(--verde-900);
  line-height: 1.05;
  letter-spacing: -0.02em;
}

.heroi__nota {
  font-size: 0.8125rem;
  color: var(--cinza-500);
}

/* Barra de rendimento: o desperdício é o que sobra dela, não outro cartão */
.barra {
  display: flex;
  height: 14px;
  margin-top: 0.35rem;
  border-radius: 7px;
  background: var(--laranja-100);
  overflow: hidden;
}

.barra__aproveitado {
  background: var(--verde-500);
  border-radius: 7px 0 0 7px;
  transition: width 0.3s ease;
}

.legenda {
  display: flex;
  flex-wrap: wrap;
  gap: 0.25rem 1.1rem;
  margin-top: 0.15rem;
  font-size: 0.8125rem;
  color: var(--cinza-700);
}

.legenda__item {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.legenda__marca {
  width: 9px;
  height: 9px;
  border-radius: 2px;
  flex-shrink: 0;
}

.legenda__marca--verde {
  background: var(--verde-500);
}

.legenda__marca--perda {
  background: var(--laranja-600);
}

.legenda__ordem {
  font-size: 0.6875rem;
  font-weight: 700;
  color: var(--cinza-300);
}

/* ------------------------------------------- Indicadores de contexto */
.secundarios {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
  gap: 1px;
  background: var(--cinza-300);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  overflow: hidden;
}

.mini {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  padding: 0.95rem 1.15rem;
  background: var(--branco);
}

.mini__ordem {
  position: absolute;
  top: 0.7rem;
  right: 0.9rem;
  font-size: 0.6875rem;
  font-weight: 700;
  color: var(--cinza-300);
}

.mini__rotulo {
  font-size: 0.6875rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--cinza-500);
  padding-right: 1.2rem;
}

.mini__valor {
  font-size: 1.25rem;
  font-weight: 700;
  color: var(--cinza-900);
  line-height: 1.2;
}

.mini__nota {
  font-size: 0.75rem;
  color: var(--cinza-500);
}

/* -------------------------------------------------- Faixa de atenção
   Deliberadamente mais leve que um cartão: sem sombra e sem borda completa.
   Ela avisa, não compete com os indicadores. */
.faixa-alerta {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  padding: 0.9rem 1.1rem;
  background: var(--branco);
  border-left: 3px solid var(--cinza-300);
  border-radius: var(--raio-sm);
}

.faixa-alerta--critico {
  border-left-color: var(--vermelho-600);
}

.faixa-alerta--aviso {
  border-left-color: var(--azul-600);
}

.faixa-alerta__topo {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.faixa-alerta__titulo {
  font-size: 0.8125rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--cinza-700);
}

.faixa-alerta__ok {
  font-size: 0.875rem;
  color: var(--cinza-500);
}

.faixa-alerta__link {
  margin-left: auto;
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--verde-700);
}

.selo {
  display: inline-grid;
  place-items: center;
  min-width: 21px;
  height: 21px;
  padding: 0 0.4rem;
  border-radius: 11px;
  background: var(--cinza-500);
  color: var(--branco);
  font-size: 0.75rem;
  font-weight: 700;
}

.faixa-alerta--critico .selo {
  background: var(--vermelho-600);
}

.faixa-alerta--aviso .selo {
  background: var(--azul-600);
}

/* Fichas: nome e o número que importa. O resto está no title e no Estoque. */
.fichas {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.ficha {
  display: inline-flex;
  align-items: center;
  gap: 0.45rem;
  padding: 0.3rem 0.65rem;
  border: 1px solid var(--cinza-300);
  border-radius: 999px;
  font-size: 0.8125rem;
  background: var(--cinza-50);
  cursor: default;
}

/*
  Os dois tipos se distinguem por matiz E por forma: vermelho redondo para
  falta de material, azul quadrado para validade. Cor sozinha não serve —
  quem tem daltonismo vermelho-verde não separaria dois tons quentes.
*/
.ficha__marca {
  width: 8px;
  height: 8px;
  flex-shrink: 0;
}

.ficha--critico {
  background: var(--vermelho-100);
  border-color: #f3b4ae;
}

.ficha--critico .ficha__marca {
  background: var(--vermelho-600);
  border-radius: 50%;
}

.ficha--aviso {
  background: var(--azul-100);
  border-color: #b2ccff;
}

.ficha--aviso .ficha__marca {
  background: var(--azul-600);
  border-radius: 2px;
}

.ficha__nome {
  overflow-wrap: anywhere;
}

.ficha__valor {
  font-weight: 700;
  color: var(--cinza-900);
}

.faixa-alerta__legenda {
  display: flex;
  flex-wrap: wrap;
  gap: 0.2rem 1rem;
  font-size: 0.75rem;
  color: var(--cinza-500);
}

.legenda__marca--critico {
  background: var(--vermelho-600);
  border-radius: 50%;
}

.legenda__marca--aviso {
  background: var(--azul-600);
  border-radius: 2px;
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
  .destaques {
    grid-template-columns: 1fr;
  }

  .heroi__valor {
    font-size: 2.1rem;
  }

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
