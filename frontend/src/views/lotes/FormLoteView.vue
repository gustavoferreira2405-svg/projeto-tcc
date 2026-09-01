<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import { useDerivacao } from '@/composables/useDerivacao'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { useCadastrosStore } from '@/stores/cadastros'
import { useOpcoesStore } from '@/stores/opcoes'

const route = useRoute()
const router = useRouter()
const cadastros = useCadastrosStore()
const opcoes = useOpcoesStore()

const editandoId = computed(() => route.params.id ?? null)

const form = ref({
  produto_id: '',
  quantidade_produzida: '',
  data_fabricacao: new Date().toISOString().slice(0, 10),
  data_validade: '',
  observacoes: '',
  materias_primas: [linhaMateriaPrimaVazia(true)],
  custos: [],
})

const erros = ref({})
const erroGeral = ref('')
const salvando = ref(false)
const carregando = ref(false)
const codigoPrevisto = ref('')

/**
 * O operador escolhe a ENTREGA recebida, não a matéria-prima solta.
 *
 * Origem, procedência, fornecedor e preço vêm do recebimento — nada disso é
 * redigitado. Antes, cada lote repetia esses dados, e dois lotes da mesma
 * entrega podiam registrar procedências diferentes.
 */
function linhaMateriaPrimaVazia(principal = false) {
  return {
    recebimento_id: '',
    principal,
    quantidade_utilizada: '',
  }
}

function linhaCustoVazia() {
  return { tipo: 'mao_de_obra', descricao: '', valor: '' }
}

// ------------------------------------------------------------- Derivação
/**
 * As linhas com o preço resolvido a partir da entrega escolhida.
 *
 * O custo unitário não está mais no formulário — ele é propriedade da compra,
 * não do consumo. A prévia precisa dele para calcular, então busca no
 * recebimento, exatamente como o servidor fará ao salvar.
 */
const linhasComPreco = computed(() =>
  form.value.materias_primas.map((linha) => ({
    ...linha,
    custo_unitario: custoUnitarioDaLinha(linha),
  })),
)

const derivados = useDerivacao(
  linhasComPreco,
  computed(() => form.value.custos),
  computed(() => form.value.quantidade_produzida),
)

const produtoSelecionado = computed(() => cadastros.produtoPorId(form.value.produto_id))
const unidadeProduto = computed(() => produtoSelecionado.value?.unidade_medida ?? '')

/** Índice da matéria-prima principal, ligado aos rádios da lista. */
const indicePrincipal = computed({
  get: () => form.value.materias_primas.findIndex((linha) => linha.principal),
  set: (indice) => {
    form.value.materias_primas.forEach((linha, i) => {
      linha.principal = i === indice
    })
  },
})

/** A entrega escolhida em cada linha, com origem, preço e saldo. */
function recebimentoDaLinha(linha) {
  return cadastros.recebimentoPorId(linha.recebimento_id)
}

const materiaPrimaPrincipal = computed(
  () => recebimentoDaLinha(form.value.materias_primas[indicePrincipal.value] ?? {})?.materia_prima ?? null,
)

/** Rendimento só é comparável se produto e MP principal usam a mesma unidade. */
const unidadesDivergentes = computed(() => {
  const unidadeMp = materiaPrimaPrincipal.value?.unidade_medida
  return Boolean(unidadeProduto.value && unidadeMp && unidadeProduto.value !== unidadeMp)
})

// ------------------------------------------------------------ Linhas
function adicionarMateriaPrima() {
  form.value.materias_primas.push(linhaMateriaPrimaVazia(form.value.materias_primas.length === 0))
}

function removerMateriaPrima(indice) {
  const eraPrincipal = form.value.materias_primas[indice].principal
  form.value.materias_primas.splice(indice, 1)

  // Remover a principal deixaria o lote sem base para o rendimento.
  if (eraPrincipal && form.value.materias_primas.length) {
    form.value.materias_primas[0].principal = true
  }
}

function adicionarCusto() {
  form.value.custos.push(linhaCustoVazia())
}

function removerCusto(indice) {
  form.value.custos.splice(indice, 1)
}

/** O preço vem da entrega — o operador não digita custo no lote. */
function custoUnitarioDaLinha(linha) {
  return Number(recebimentoDaLinha(linha)?.custo_unitario) || 0
}

function custoTotalDaLinha(linha) {
  return (Number(linha.quantidade_utilizada) || 0) * custoUnitarioDaLinha(linha)
}

/** Saldo da entrega escolhida. Null quando a quantidade recebida é desconhecida. */
function saldoDaLinha(linha) {
  const saldo = recebimentoDaLinha(linha)?.saldo
  return saldo === null || saldo === undefined ? null : Number(saldo)
}

/**
 * Avisa antes de enviar quando a quantidade lançada passa do saldo. O
 * back-end barra de qualquer forma; o aviso aqui evita a viagem perdida.
 */
function excedeSaldo(linha) {
  const saldo = saldoDaLinha(linha)
  return saldo !== null && (Number(linha.quantidade_utilizada) || 0) > saldo
}

// -------------------------------------------------------- Código previsto
watch(
  () => [form.value.produto_id, form.value.data_fabricacao],
  async ([produtoId, data]) => {
    if (editandoId.value || !produtoId || !data) {
      codigoPrevisto.value = ''
      return
    }
    try {
      const { codigo_lote } = await lotesApi.proximoCodigo(produtoId, data)
      codigoPrevisto.value = codigo_lote
    } catch {
      codigoPrevisto.value = ''
    }
  },
)

// --------------------------------------------------------------- Ações
async function salvar() {
  salvando.value = true
  erros.value = {}
  erroGeral.value = ''

  const dados = {
    ...form.value,
    data_validade: form.value.data_validade || null,
    observacoes: form.value.observacoes || null,
  }

  try {
    const lote = editandoId.value
      ? await lotesApi.atualizar(editandoId.value, dados)
      : await lotesApi.criar(dados)

    router.push({ name: 'lotes.detalhe', params: { id: lote.id } })
  } catch (erro) {
    erros.value = errosDeValidacao(erro)
    erroGeral.value = Object.keys(erros.value).length
      ? 'Verifique os campos destacados abaixo.'
      : mensagemDeErro(erro, 'Não foi possível registrar o lote.')
    window.scrollTo({ top: 0, behavior: 'smooth' })
  } finally {
    salvando.value = false
  }
}

async function carregarParaEdicao() {
  carregando.value = true
  try {
    const lote = await lotesApi.obter(editandoId.value)
    form.value = {
      produto_id: lote.produto_id,
      quantidade_produzida: lote.quantidade_produzida,
      data_fabricacao: lote.data_fabricacao,
      data_validade: lote.data_validade ?? '',
      observacoes: lote.observacoes ?? '',
      materias_primas: lote.materias_primas.map((mp) => ({
        recebimento_id: mp.recebimento_id,
        principal: mp.principal,
        quantidade_utilizada: mp.quantidade_utilizada,
      })),
      custos: lote.custos.map((c) => ({
        tipo: c.tipo,
        descricao: c.descricao,
        valor: c.valor,
      })),
    }
    codigoPrevisto.value = lote.codigo_lote
  } catch (erro) {
    erroGeral.value = mensagemDeErro(erro, 'Não foi possível carregar o lote.')
  } finally {
    carregando.value = false
  }
}

onMounted(async () => {
  await Promise.all([cadastros.carregar(), opcoes.carregar()])
  if (editandoId.value) await carregarParaEdicao()
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>{{ editandoId ? 'Editar lote' : 'Registrar lote de produção' }}</h1>
      <p class="texto-secundario">
        Este é o único lançamento do sistema. A rastreabilidade, os custos e os indicadores são
        gerados automaticamente a partir do que você registrar aqui.
      </p>
    </header>

    <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>
    <p v-if="carregando" class="texto-secundario">Carregando…</p>

    <form class="disposicao" novalidate @submit.prevent="salvar">
      <div class="pilha pilha--md">
        <!-- ============================================ 1. Dados do lote -->
        <section class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <h2>1. Dados do lote</h2>

            <div class="grade grade--2">
              <CampoSelecao
                v-model="form.produto_id"
                rotulo="Produto"
                obrigatorio
                placeholder="Selecione o produto"
                :opcoes="cadastros.produtosParaSelecao"
                :erro="erros.produto_id"
              />
              <CampoTexto
                v-model="form.quantidade_produzida"
                :rotulo="`Quantidade produzida${unidadeProduto ? ` (${unidadeProduto})` : ''}`"
                tipo="number"
                passo="0.0001"
                inputmode="decimal"
                obrigatorio
                :erro="erros.quantidade_produzida"
                ajuda="Quanto de produto acabado saiu deste lote"
              />
            </div>

            <div class="grade grade--2">
              <CampoTexto
                v-model="form.data_fabricacao"
                rotulo="Data de fabricação"
                tipo="date"
                obrigatorio
                :erro="erros.data_fabricacao"
              />
              <CampoTexto
                v-model="form.data_validade"
                rotulo="Data de validade"
                tipo="date"
                :erro="erros.data_validade"
                ajuda="Opcional"
              />
            </div>

            <CampoTexto
              v-model="form.observacoes"
              rotulo="Observações"
              multilinha
              :erro="erros.observacoes"
            />

            <p v-if="codigoPrevisto" class="codigo">
              <span class="codigo__rotulo">
                {{ editandoId ? 'Código do lote' : 'Código previsto' }}
              </span>
              <strong class="codigo__valor numero">{{ codigoPrevisto }}</strong>
              <span v-if="!editandoId" class="campo__ajuda">
                Gerado pelo sistema ao salvar. Pode mudar se outro lote do mesmo produto for
                registrado antes.
              </span>
            </p>
          </div>
        </section>

        <!-- ====================================== 2. Matérias-primas -->
        <section class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <div class="secao__topo">
              <div class="pilha">
                <h2>2. Matérias-primas utilizadas</h2>
                <p class="texto-secundario">
                  Cada linha registra o consumo, a origem e o custo. É daqui que sai a
                  rastreabilidade do lote.
                </p>
              </div>
            </div>

            <p v-if="erros.materias_primas" class="alerta alerta--erro" role="alert">
              {{ erros.materias_primas }}
            </p>

            <div
              v-for="(linha, indice) in form.materias_primas"
              :key="indice"
              class="linha"
              :class="{ 'linha--principal': linha.principal }"
            >
              <div class="linha__topo">
                <label class="principal">
                  <input
                    v-model="indicePrincipal"
                    type="radio"
                    name="materia-prima-principal"
                    :value="indice"
                  />
                  <span>Principal</span>
                </label>
                <button
                  v-if="form.materias_primas.length > 1"
                  class="botao-link botao-link--perigo"
                  type="button"
                  @click="removerMateriaPrima(indice)"
                >
                  Remover
                </button>
              </div>

              <CampoSelecao
                v-model="linha.recebimento_id"
                rotulo="Lote de matéria-prima recebido"
                obrigatorio
                placeholder="Selecione a entrega consumida"
                :opcoes="cadastros.recebimentosParaSelecao"
                :erro="erros[`materias_primas.${indice}.recebimento_id`]"
                ajuda="A origem, o fornecedor e o preço vêm da entrega — você não redigita nada disso."
              />

              <!-- Origem resolvida a partir da entrega, só para conferência -->
              <dl v-if="recebimentoDaLinha(linha)" class="origem">
                <div>
                  <dt>Procedência</dt>
                  <dd>{{ recebimentoDaLinha(linha).procedencia }}</dd>
                </div>
                <div>
                  <dt>Fornecedor</dt>
                  <dd>{{ recebimentoDaLinha(linha).fornecedor?.nome ?? 'Não informado' }}</dd>
                </div>
                <div>
                  <dt>Preço pago</dt>
                  <dd class="numero">{{ formatarMoeda(custoUnitarioDaLinha(linha)) }}</dd>
                </div>
                <div v-if="recebimentoDaLinha(linha).data_validade">
                  <dt>Validade</dt>
                  <dd>{{ formatarData(recebimentoDaLinha(linha).data_validade) }}</dd>
                </div>
              </dl>

              <div class="grade grade--3">
                <CampoTexto
                  v-model="linha.quantidade_utilizada"
                  rotulo="Quantidade utilizada"
                  tipo="number"
                  passo="0.0001"
                  inputmode="decimal"
                  obrigatorio
                  :erro="erros[`materias_primas.${indice}.quantidade_utilizada`]"
                  :ajuda="
                    saldoDaLinha(linha) !== null
                      ? `Saldo disponível: ${formatarQuantidade(saldoDaLinha(linha), recebimentoDaLinha(linha)?.materia_prima?.unidade_medida)}`
                      : undefined
                  "
                />
                <div class="calculado">
                  <span class="campo__rotulo">Custo desta linha</span>
                  <strong class="numero">{{ formatarMoeda(custoTotalDaLinha(linha)) }}</strong>
                  <span class="campo__ajuda">quantidade × preço da entrega</span>
                </div>
                <div v-if="saldoDaLinha(linha) !== null" class="calculado">
                  <span class="campo__rotulo">Sobra após este lote</span>
                  <strong class="numero" :class="{ 'numero--negativo': excedeSaldo(linha) }">
                    {{
                      formatarQuantidade(
                        saldoDaLinha(linha) - (Number(linha.quantidade_utilizada) || 0),
                        recebimentoDaLinha(linha)?.materia_prima?.unidade_medida,
                      )
                    }}
                  </strong>
                  <span class="campo__ajuda">saldo − quantidade utilizada</span>
                </div>
              </div>

              <p v-if="excedeSaldo(linha)" class="alerta alerta--atencao">
                Esta entrega tem apenas
                {{ formatarQuantidade(saldoDaLinha(linha), recebimentoDaLinha(linha)?.materia_prima?.unidade_medida) }}
                em saldo. Não é possível consumir mais do que entrou.
              </p>
            </div>

            <div>
              <button class="botao botao--secundario" type="button" @click="adicionarMateriaPrima">
                + Adicionar matéria-prima
              </button>
            </div>
          </div>
        </section>

        <!-- ============================================ 3. Custos do lote -->
        <section class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <div class="pilha">
              <h2>3. Custos atribuídos ao lote</h2>
              <p class="texto-secundario">
                Mão de obra e custos indiretos. Diferente da matéria-prima, que é medida acima,
                estes valores são <strong>atribuídos por você</strong>: a conta de energia ou de
                água chega por mês, e quanto dela cabe a este lote depende do critério que você
                adotar. O sistema registra o valor informado sem arbitrar esse critério.
              </p>
              <p class="texto-secundario">
                A matéria-prima não entra aqui — ela já foi lançada acima, e repetir dobraria o
                custo do lote.
              </p>
            </div>

            <div v-for="(custo, indice) in form.custos" :key="indice" class="linha">
              <div class="grade grade--custos">
                <CampoSelecao
                  v-model="custo.tipo"
                  rotulo="Tipo"
                  :opcoes="opcoes.tiposCusto"
                  :erro="erros[`custos.${indice}.tipo`]"
                />
                <CampoTexto
                  v-model="custo.descricao"
                  rotulo="Descrição"
                  obrigatorio
                  :erro="erros[`custos.${indice}.descricao`]"
                />
                <CampoTexto
                  v-model="custo.valor"
                  rotulo="Valor (R$)"
                  tipo="number"
                  passo="0.01"
                  inputmode="decimal"
                  obrigatorio
                  :erro="erros[`custos.${indice}.valor`]"
                />
                <button
                  class="botao-link botao-link--perigo linha__remover"
                  type="button"
                  @click="removerCusto(indice)"
                >
                  Remover
                </button>
              </div>
            </div>

            <p v-if="!form.custos.length" class="texto-secundario">
              Nenhum custo atribuído. O custo do lote será apenas o da matéria-prima apurada.
            </p>

            <div>
              <button class="botao botao--secundario" type="button" @click="adicionarCusto">
                + Adicionar custo
              </button>
            </div>
          </div>
        </section>
      </div>

      <!-- ================================================ Painel derivado -->
      <aside class="resumo">
        <div class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <h2>O que este lote vai gerar</h2>
            <p class="texto-secundario">
              Calculado enquanto você digita. Nenhum destes valores é digitado.
            </p>

            <dl class="indicadores">
              <div class="indicador">
                <dt>Custo total</dt>
                <dd class="numero">{{ formatarMoeda(derivados.custoTotal.value) }}</dd>
              </div>
              <div class="indicador">
                <dt>Custo por {{ unidadeProduto || 'unidade' }}</dt>
                <dd class="numero">{{ formatarMoeda(derivados.custoUnitario.value) }}</dd>
              </div>
              <div class="indicador">
                <dt>Rendimento</dt>
                <dd class="numero">{{ formatarPercentual(derivados.rendimentoPct.value) }}</dd>
              </div>
              <div class="indicador">
                <dt>Desperdício</dt>
                <dd class="numero">{{ formatarPercentual(derivados.desperdicioPct.value) }}</dd>
              </div>
            </dl>

            <p class="composicao texto-secundario">
              Apurado (matéria-prima) {{ formatarMoeda(derivados.custoMateriaPrima.value) }} +
              atribuído {{ formatarMoeda(derivados.custoOutros.value) }}
            </p>

            <p v-if="derivados.materiaPrimaPrincipal.value" class="composicao texto-secundario">
              Rendimento sobre
              {{ formatarQuantidade(derivados.materiaPrimaPrincipal.value, materiaPrimaPrincipal?.unidade_medida) }}
              de {{ materiaPrimaPrincipal?.nome ?? 'matéria-prima principal' }}
            </p>

            <p v-if="unidadesDivergentes" class="alerta alerta--atencao">
              O produto é medido em <strong>{{ unidadeProduto }}</strong> e a matéria-prima
              principal em <strong>{{ materiaPrimaPrincipal?.unidade_medida }}</strong>. O
              rendimento só faz sentido entre grandezas comparáveis — confira se a principal está
              correta.
            </p>

            <div class="resumo__acoes">
              <button class="botao botao--primario botao--bloco" type="submit" :disabled="salvando">
                {{ salvando ? 'Salvando…' : editandoId ? 'Salvar alterações' : 'Registrar lote' }}
              </button>
              <RouterLink class="botao botao--secundario botao--bloco" :to="{ name: 'lotes' }">
                Cancelar
              </RouterLink>
            </div>
          </div>
        </div>
      </aside>
    </form>
  </section>
</template>

<style scoped>
.disposicao {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  gap: 1.25rem;
  align-items: start;
}

.resumo {
  position: sticky;
  top: 76px;
}

.grade {
  display: grid;
  gap: 1rem;
}
.grade--2 {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}
.grade--3 {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}
.grade--custos {
  grid-template-columns: 160px minmax(0, 1fr) 140px auto;
  align-items: end;
}

.secao__topo {
  display: flex;
  justify-content: space-between;
  gap: 1rem;
}

.linha {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  padding: 1rem;
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  background: var(--cinza-50);
}

.linha--principal {
  border-color: var(--verde-500);
  background: var(--verde-100);
}

.linha__topo {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
}

.linha__remover {
  align-self: end;
  margin-bottom: 0.35rem;
}

.principal {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  min-height: 32px;
  font-size: 0.9375rem;
  font-weight: 600;
  cursor: pointer;
}

.principal input {
  width: 20px;
  height: 20px;
  accent-color: var(--verde-700);
}

/* Origem resolvida a partir da entrega: leitura, nao entrada */
.origem {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 0.6rem 1rem;
  padding: 0.75rem 0.9rem;
  background: var(--branco);
  border: 1px dashed var(--cinza-300);
  border-radius: var(--raio-sm);
}

.origem dt {
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
  color: var(--cinza-500);
}

.origem dd {
  margin: 0.1rem 0 0;
  font-size: 0.875rem;
}

.calculado {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  justify-content: center;
}

.calculado strong {
  font-size: 1.05rem;
  min-height: var(--alvo);
  display: flex;
  align-items: center;
}

.codigo {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  padding: 0.75rem 1rem;
  background: var(--cinza-100);
  border-radius: var(--raio);
}

.codigo__rotulo {
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--cinza-500);
}

.codigo__valor {
  font-size: 1.15rem;
  letter-spacing: 0.02em;
}

.indicadores {
  margin: 0;
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
}

.indicador {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
  padding-bottom: 0.6rem;
  border-bottom: 1px solid var(--cinza-100);
}

.indicador:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.indicador dt {
  font-size: 0.9375rem;
  color: var(--cinza-700);
}

.indicador dd {
  margin: 0;
  font-size: 1.15rem;
  font-weight: 700;
  color: var(--verde-900);
}

.composicao {
  font-size: 0.8125rem;
}

.resumo__acoes {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  padding-top: 0.5rem;
}

.resumo__acoes .botao {
  text-decoration: none;
}

@media (max-width: 1024px) {
  .disposicao {
    grid-template-columns: 1fr;
  }

  .resumo {
    position: static;
    order: -1;
  }
}

@media (max-width: 700px) {
  .grade--2,
  .grade--3,
  .grade--custos {
    grid-template-columns: 1fr;
  }

  .linha__remover {
    align-self: start;
  }
}
</style>
