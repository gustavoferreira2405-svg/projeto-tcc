<script setup>
import { computed, onMounted, ref } from 'vue'

import { estoqueApi } from '@/api/estoque'
import { mensagemDeErro } from '@/api/http'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { useCadastrosStore } from '@/stores/cadastros'

const cadastros = useCadastrosStore()

const saldos = ref([])
const resumo = ref(null)
const lotes = ref([])
const alertas = ref(null)
const carregando = ref(false)
const erro = ref('')

const materiaPrimaSelecionada = ref('')
const somenteComSaldo = ref(true)
const diasDeAlerta = ref(30)
const verTodosOsAlertas = ref(false)

const LIMITE_DE_ALERTAS = 3

const alertasOrdenados = computed(() => {
  if (!alertas.value) return []

  const repor = alertas.value.abaixo_do_minimo.map((dado) => ({
    chave: `min-${dado.materia_prima_id}`,
    tipo: 'minimo',
    dado,
  }))

  const vencendo = [...alertas.value.vencendo]
    .sort((a, b) => a.dias_para_vencer - b.dias_para_vencer)
    .map((dado) => ({
      chave: `val-${dado.recebimento_id}`,
      tipo: 'validade',
      dado,
    }))

  return [...repor, ...vencendo]
})

const alertasVisiveis = computed(() =>
  verTodosOsAlertas.value
    ? alertasOrdenados.value
    : alertasOrdenados.value.slice(0, LIMITE_DE_ALERTAS),
)

const prazosDeAlerta = [
  { valor: 7, rotulo: '7 dias' },
  { valor: 15, rotulo: '15 dias' },
  { valor: 30, rotulo: '30 dias' },
  { valor: 60, rotulo: '60 dias' },
]

const colunasSaldo = [
  { chave: 'nome', rotulo: 'Matéria-prima' },
  { chave: 'total_recebido', rotulo: 'Recebido', alinhamento: 'direita' },
  { chave: 'total_consumido', rotulo: 'Consumido', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Saldo', alinhamento: 'direita' },
  { chave: 'estoque_minimo', rotulo: 'Mínimo', alinhamento: 'direita' },
]

const colunasLotes = [
  { chave: 'numero_lote', rotulo: 'Lote' },
  { chave: 'materia_prima', rotulo: 'Matéria-prima' },
  { chave: 'fornecedor', rotulo: 'Fornecedor' },
  { chave: 'quantidade_recebida', rotulo: 'Recebido', alinhamento: 'direita' },
  { chave: 'quantidade_consumida', rotulo: 'Consumido', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Saldo', alinhamento: 'direita' },
  { chave: 'data_validade', rotulo: 'Validade' },
]

const opcoesMateriaPrima = computed(() => [
  { valor: '', rotulo: 'Todas' },
  ...cadastros.materiasPrimasParaSelecao,
])

const opcoesSaldo = [
  { valor: true, rotulo: 'Só com saldo' },
  { valor: false, rotulo: 'Todos os lotes' },
]

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const [resSaldo, resAlertas] = await Promise.all([
      estoqueApi.saldo(),
      estoqueApi.alertas({ dias: diasDeAlerta.value }),
    ])
    saldos.value = resSaldo.data
    resumo.value = resSaldo.resumo
    alertas.value = resAlertas
    await carregarLotes()
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar o estoque.')
  } finally {
    carregando.value = false
  }
}

async function recarregarAlertas() {
  try {
    verTodosOsAlertas.value = false
    alertas.value = await estoqueApi.alertas({ dias: diasDeAlerta.value })
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível atualizar os alertas.')
  }
}

async function carregarLotes() {
  lotes.value = await estoqueApi.porLote({
    materia_prima_id: materiaPrimaSelecionada.value || undefined,
    com_saldo: somenteComSaldo.value ? 1 : undefined,
  })
}

onMounted(async () => {
  await cadastros.carregar()
  await carregar()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Estoque de matéria-prima</h1>
      <p class="texto-secundario">
        O saldo não é lançado nem mantido em paralelo: é
        <strong>o que foi recebido menos o que os lotes consumiram</strong>, calculado a cada
        consulta. Por isso não tem como divergir da produção.
      </p>
    </header>
    <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
    <p v-else-if="carregando && !resumo" class="texto-secundario">Carregando…</p>
    <template v-if="resumo">
      <div v-if="alertas" class="cartao" :class="{ 'cartao--alerta': alertas.total > 0 }">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="alertas__cabecalho">
            <h2>Precisa de atenção ({{ alertas.total }})</h2>
            <CampoSelecao
              v-model="diasDeAlerta"
              rotulo="Avisar validade com"
              :opcoes="prazosDeAlerta"
              @update:model-value="recarregarAlertas"
            />
          </div>
          <div v-if="alertas.total" class="resumo">
            <span v-if="alertas.abaixo_do_minimo.length" class="resumo__parte">
              <strong>{{ alertas.abaixo_do_minimo.length }}</strong> para repor
            </span>
            <span v-if="alertas.vencendo.length" class="resumo__parte">
              <strong>{{ alertas.vencendo.length }}</strong>
              vencendo em até {{ alertas.dias_para_alerta_de_validade }} dias
            </span>
          </div>

          <ul v-if="alertas.total" class="alertas">
            <li v-for="item in alertasVisiveis" :key="item.chave">
              <span class="alertas__tipo" :class="`alertas__tipo--${item.tipo}`">
                {{ item.tipo === 'minimo' ? 'repor' : 'validade' }}
              </span>
              <span class="alertas__texto">
                <template v-if="item.tipo === 'minimo'">
                  <strong>{{ item.dado.nome }}</strong> está com
                  {{ formatarQuantidade(item.dado.saldo, item.dado.unidade_medida) }}, abaixo do
                  mínimo de
                  {{ formatarQuantidade(item.dado.estoque_minimo, item.dado.unidade_medida) }}.
                </template>
                <template v-else>
                  Lote <strong class="numero">{{ item.dado.numero_lote }}</strong> de
                  {{ item.dado.materia_prima.nome }},
                  {{ formatarQuantidade(item.dado.saldo, item.dado.materia_prima.unidade_medida) }}
                  em estoque,
                  <template v-if="item.dado.dias_para_vencer < 0">
                    <strong>vencido há {{ Math.abs(item.dado.dias_para_vencer) }} dias</strong>.
                  </template>
                  <template v-else>
                    vence em <strong>{{ item.dado.dias_para_vencer }} dias</strong>.
                  </template>
                </template>
              </span>
            </li>
          </ul>

          <button
            v-if="alertasOrdenados.length > LIMITE_DE_ALERTAS"
            class="botao-link"
            type="button"
            :aria-expanded="verTodosOsAlertas"
            @click="verTodosOsAlertas = !verTodosOsAlertas"
          >
            {{
              verTodosOsAlertas
                ? 'Mostrar menos'
                : `Ver os outros ${alertasOrdenados.length - LIMITE_DE_ALERTAS}`
            }}
          </button>

          <p v-if="!alertas.total" class="texto-secundario">
            Nenhuma matéria-prima abaixo do mínimo, e nenhum lote vencendo nos próximos
            {{ alertas.dias_para_alerta_de_validade }} dias.
          </p>
        </div>
      </div>
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Saldo por matéria-prima</h2>
            <p class="texto-secundario">
              {{ resumo.materias_primas }} matéria(s)-prima(s) ·
              {{ resumo.abaixo_do_minimo }} abaixo do mínimo
            </p>
          </div>
          <TabelaCadastro :colunas="colunasSaldo" :linhas="saldos" :carregando="false">
            <template #celula-nome="{ linha }">
              {{ linha.nome }}
              <span v-if="linha.saldo_incompleto" class="etiqueta etiqueta--aviso" :title="`${linha.recebimentos_sem_quantidade} entrega(s) sem quantidade conhecida`">
                saldo parcial
              </span>
            </template>
            <template #celula-total_recebido="{ linha }">
              <span class="numero">{{ formatarQuantidade(linha.total_recebido, linha.unidade_medida) }}</span>
            </template>
            <template #celula-total_consumido="{ linha }">
              <span class="numero">{{ formatarQuantidade(linha.total_consumido, linha.unidade_medida) }}</span>
            </template>
            <template #celula-saldo="{ linha }">
              <strong class="numero" :class="{ 'numero--alerta': linha.abaixo_do_minimo }">
                {{ formatarQuantidade(linha.saldo, linha.unidade_medida) }}
              </strong>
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
                De qual entrega ainda há sobra, e qual vence primeiro. Ordenado por validade.
              </p>
            </div>
            <div class="controles">
              <CampoSelecao
                v-model="materiaPrimaSelecionada"
                rotulo="Matéria-prima"
                :opcoes="opcoesMateriaPrima"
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
            <template #celula-numero_lote="{ linha }">
              <strong class="numero">{{ linha.numero_lote }}</strong>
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
              {{ formatarData(linha.data_validade) }}
              <span
                v-if="linha.dias_para_vencer !== null && linha.dias_para_vencer <= diasDeAlerta"
                class="etiqueta etiqueta--alerta"
              >
                {{ linha.dias_para_vencer < 0 ? 'vencido' : `${linha.dias_para_vencer}d` }}
              </span>
            </template>
          </TabelaCadastro>
        </div>
      </div>
    </template>
  </section>
</template>
<style scoped>
.cartao--alerta {
  border-color: var(--laranja-600);
  border-width: 2px;
  background: var(--laranja-100);
}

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

.resumo {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.resumo__parte {
  padding: 0.3rem 0.7rem;
  border-radius: 999px;
  background: var(--branco);
  border: 1px solid var(--cinza-300);
  font-size: 0.875rem;
  color: var(--cinza-700);
}

.resumo__parte strong {
  color: var(--cinza-900);
}

.alertas {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
  font-size: 0.9375rem;
}

.alertas li {
  display: flex;
  align-items: baseline;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.alertas__texto {
  flex: 1 1 14rem;
}

.alertas__tipo {
  padding: 0.05rem 0.5rem;
  border-radius: 999px;
  font-size: 0.6875rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  white-space: nowrap;
}

.alertas__tipo--minimo {
  background: var(--vermelho-100);
  color: #7a271a;
  border: 1px solid #fda29b;
}

.alertas__tipo--validade {
  background: var(--branco);
  color: #7a3c06;
  border: 1px solid #f5c98a;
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
  color: var(--vermelho-600);
}

.etiqueta {
  display: inline-block;
  margin-left: 0.35rem;
  padding: 0.05rem 0.45rem;
  border-radius: 999px;
  font-size: 0.7rem;
  font-weight: 700;
}

.etiqueta--alerta {
  background: var(--laranja-100);
  color: #7a3c06;
  border: 1px solid #f5c98a;
}

.etiqueta--aviso {
  background: var(--cinza-100);
  color: var(--cinza-700);
  border: 1px solid var(--cinza-300);
}

@media (max-width: 860px) {
  .controles {
    width: 100%;
  }
}
</style>
