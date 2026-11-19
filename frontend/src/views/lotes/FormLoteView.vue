<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { buscarProdutos, buscarRecebimentos, opcaoDeProduto, opcaoDeRecebimento } from '@/api/busca'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import LerEtiqueta from '@/components/etiquetas/LerEtiqueta.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import ConferenciaDeValores from '@/components/ui/ConferenciaDeValores.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import { useAlteracoesPendentes } from '@/composables/useAlteracoesPendentes'
import { useConferencia } from '@/composables/useConferencia'
import { useDerivacao } from '@/composables/useDerivacao'
import { useEscolhidas } from '@/composables/useEscolhidas'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { hoje, LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useAvisosStore } from '@/stores/avisos'

const route = useRoute()
const router = useRouter()
const veCustos = computed(() => useAuthStore().pode('custos.ver'))

const editandoId = computed(() => route.params.id ?? null)

const form = ref({
  produto_id: '',
  quantidade_produzida: '',
  data_fabricacao: hoje(),
  data_validade: '',
  observacoes: '',
  materias_primas: [linhaMateriaPrimaVazia(true)],
})

const { marcarComoSalvo } = useAlteracoesPendentes(() => form.value)

const erros = ref({})
const erroGeral = ref('')
const salvando = ref(false)
const conferencia = useConferencia(() => form.value)
const acaoConfirmada = computed(() => (editandoId.value ? 'Está certo, salvar' : 'Está certo, registrar'))
const carregando = ref(false)
const codigoPrevisto = ref('')

function linhaMateriaPrimaVazia(principal = false) {
  return {
    recebimento_id: '',
    principal,
    quantidade_utilizada: '',
  }
}

const linhasComPreco = computed(() =>
  form.value.materias_primas.map((linha) => ({
    ...linha,
    materia_prima_id: recebimentoDaLinha(linha)?.materia_prima?.id ?? null,
    custo_unitario: custoUnitarioDaLinha(linha),
  })),
)

const derivados = useDerivacao(
  linhasComPreco,
  computed(() => form.value.quantidade_produzida),
)

const buscarProdutosAtivos = buscarProdutos(() => ({ ativos: true }))
const produtos = useEscolhidas(buscarProdutosAtivos, opcaoDeProduto)
const unidadeProduto = computed(() => produtos.registro(form.value.produto_id)?.unidade_medida ?? '')

const indicePrincipal = computed({
  get: () => form.value.materias_primas.findIndex((linha) => linha.principal),
  set: (indice) => {
    form.value.materias_primas.forEach((linha, i) => {
      linha.principal = i === indice
    })
  },
})

const buscarEntregas = buscarRecebimentos(() => ({
  com_saldo: true,
  lote_id: editandoId.value,
  validos_em: form.value.data_fabricacao,
}))
const entregas = useEscolhidas(buscarEntregas, opcaoDeRecebimento)

function recebimentoDaLinha(linha) {
  return entregas.registro(linha.recebimento_id)
}

const materiaPrimaPrincipal = computed(
  () => recebimentoDaLinha(form.value.materias_primas[indicePrincipal.value] ?? {})?.materia_prima ?? null,
)

const unidadesDivergentes = computed(() => {
  const unidadeMp = materiaPrimaPrincipal.value?.unidade_medida
  return Boolean(unidadeProduto.value && unidadeMp && unidadeProduto.value !== unidadeMp)
})

function adicionarMateriaPrima() {
  form.value.materias_primas.push(linhaMateriaPrimaVazia(form.value.materias_primas.length === 0))
}

const recebimentosNoLote = computed(() =>
  form.value.materias_primas.map((linha) => linha.recebimento_id).filter(Boolean),
)

async function usarEtiqueta({ registro }) {
  entregas.guardarRegistro(registro)
  let indice = form.value.materias_primas.findIndex((linha) => !linha.recebimento_id)
  if (indice === -1) {
    adicionarMateriaPrima()
    indice = form.value.materias_primas.length - 1
  }
  form.value.materias_primas[indice].recebimento_id = registro.id
  await nextTick()
  document.querySelector(`[data-linha="${indice}"] input[type="number"]`)?.focus()
}

function removerMateriaPrima(indice) {
  const eraPrincipal = form.value.materias_primas[indice].principal
  form.value.materias_primas.splice(indice, 1)

  if (eraPrincipal && form.value.materias_primas.length) {
    form.value.materias_primas[0].principal = true
  }
}

function vencidaNaFabricacao(linha) {
  const validade = recebimentoDaLinha(linha)?.data_validade
  return Boolean(validade && form.value.data_fabricacao && validade < form.value.data_fabricacao)
}

function custoUnitarioDaLinha(linha) {
  return Number(recebimentoDaLinha(linha)?.custo_unitario) || 0
}

function custoTotalDaLinha(linha) {
  return (Number(linha.quantidade_utilizada) || 0) * custoUnitarioDaLinha(linha)
}

function saldoDaLinha(linha) {
  const saldo = recebimentoDaLinha(linha)?.saldo
  return saldo === null || saldo === undefined ? null : Number(saldo)
}

function excedeSaldo(linha) {
  const saldo = saldoDaLinha(linha)
  return saldo !== null && (Number(linha.quantidade_utilizada) || 0) > saldo
}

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

async function salvar() {
  salvando.value = true
  erros.value = {}
  erroGeral.value = ''

  const dados = {
    ...form.value,
    data_validade: form.value.data_validade || null,
    observacoes: form.value.observacoes || null,
    ...conferencia.confirmacao(),
  }

  try {
    const lote = editandoId.value
      ? await lotesApi.atualizar(editandoId.value, dados)
      : await lotesApi.criar(dados)

    marcarComoSalvo()

    useAvisosStore().avisar(editandoId.value ? `Lote ${lote.codigo_lote} atualizado.` : `Lote ${lote.codigo_lote} registrado.`)
    router.push({ name: 'lotes.detalhe', params: { id: lote.id } })
  } catch (erro) {
    if (conferencia.receber(erro)) return
    conferencia.limpar()
    erros.value = errosDeValidacao(erro)
    erroGeral.value = Object.keys(erros.value).length
      ? 'Revise os campos destacados.'
      : mensagemDeErro(erro, 'Não foi possível registrar o lote.')
    await nextTick()
    const campoComErro = document.querySelector('#conteudo [aria-invalid="true"]')
    if (campoComErro) campoComErro.focus()
    else window.scrollTo({ top: 0 })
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
    }
    codigoPrevisto.value = lote.codigo_lote
    produtos.guardarRegistro(lote.produto)
    await entregas.carregar(lote.materias_primas.map((mp) => mp.recebimento_id))
    marcarComoSalvo()
  } catch (erro) {
    erroGeral.value = mensagemDeErro(erro, 'Não foi possível carregar o lote.')
  } finally {
    carregando.value = false
  }
}

onMounted(() => {
  if (editandoId.value) carregarParaEdicao()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>{{ editandoId ? 'Editar lote' : 'Registrar lote de produção' }}</h1>
      <p class="texto-secundario">Informe o produto, a quantidade produzida e as matérias-primas usadas.</p>
      <ComoFunciona topico="registrar-lote">
        <p>
          Este é o lançamento da produção. A rastreabilidade, o custo e os números do painel saem
          do que você registrar aqui, sem nenhum outro lançamento.
        </p>
        <p>
          Por isso vale conferir o lote de origem de cada matéria-prima: é por ele que se chega ao
          fornecedor num recall.
        </p>
        <p>
          Para escolher a matéria-prima sem erro, use Ler etiqueta e aponte a câmera para a
          etiqueta do recebimento colada no palete. Sem câmera, digite o código impresso embaixo do
          QR Code.
        </p>
      </ComoFunciona>
    </header>
    <ResumoErros v-if="erroGeral" :erros="erros" :mensagem="erroGeral" />
    <EstadoCarregando v-if="carregando" forma="pagina" rotulo="Carregando o lote…" />
    <form v-else id="form-lote" class="disposicao" novalidate @submit.prevent="salvar">
      <div class="pilha pilha--md">
        <section class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <h2>1. Dados do lote</h2>
            <div class="grade grade--2">
              <CampoBusca
                v-model="form.produto_id"
                rotulo="Produto"
                obrigatorio
                placeholder="Digite o nome do produto"
                :buscar="buscarProdutosAtivos"
                :opcao-atual="produtos.opcao(form.produto_id)"
                :erro="erros.produto_id"
                @escolher="produtos.guardar"
              />
              <CampoTexto
                v-model="form.quantidade_produzida"
                data-campo="quantidade_produzida"
                :rotulo="`Quantidade produzida${unidadeProduto ? ` (${unidadeProduto})` : ''}`"
                tipo="number"
                passo="0.0001"
                inputmode="decimal"
                :minimo="LIMITES.QUANTIDADE_MINIMA"
                :maximo="LIMITES.QUANTIDADE_MAXIMA"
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
                :minimo="LIMITES.DATA_MINIMA"
                :maximo="LIMITES.HOJE"
                obrigatorio
                :erro="erros.data_fabricacao"
              />
              <CampoTexto
                v-model="form.data_validade"
                rotulo="Data de validade"
                tipo="date"
                :minimo="form.data_fabricacao || LIMITES.DATA_MINIMA"
                :maximo="LIMITES.DATA_MAXIMA"
                :erro="erros.data_validade"
                ajuda="Opcional"
              />
            </div>
            <CampoTexto
              v-model="form.observacoes"
              rotulo="Observações"
              multilinha
              :limite-caracteres="LIMITES.TEXTO_LONGO"
              :erro="erros.observacoes"
            />
            <p v-if="codigoPrevisto" class="codigo">
              <span class="codigo__rotulo">
                {{ editandoId ? 'Código do lote' : 'Código previsto' }}
              </span>
              <span><EtiquetaLote :codigo="codigoPrevisto" /></span>
              <span v-if="!editandoId" class="campo__ajuda">
                Gerado pelo sistema ao salvar. Pode mudar se outro lote do mesmo produto for
                registrado antes.
              </span>
            </p>
          </div>
        </section>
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
              :data-linha="indice"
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
              <CampoBusca
                v-model="linha.recebimento_id"
                rotulo="Lote de matéria-prima recebido"
                obrigatorio
                placeholder="Digite a matéria-prima, o código ou o lote do fornecedor"
                :buscar="buscarEntregas"
                :opcao-atual="entregas.opcao(linha.recebimento_id)"
                :erro="erros[`materias_primas.${indice}.recebimento_id`]"
                ajuda="Só aparecem recebimentos com saldo e dentro da validade na data de fabricação, os que vencem primeiro no alto. A origem, o fornecedor e o preço vêm do recebimento."
                @escolher="entregas.guardar"
              />
              <p v-if="vencidaNaFabricacao(linha)" class="alerta alerta--atencao">
                <strong class="alerta__rotulo">Atenção.</strong>
                Este recebimento venceu em {{ formatarData(recebimentoDaLinha(linha).data_validade) }}, antes
                da data de fabricação. Matéria-prima vencida não pode ser usada. Escolha outro recebimento
                ou confira a data.
              </p>
              <dl v-if="recebimentoDaLinha(linha)" class="origem">
                <div>
                  <dt>Procedência</dt>
                  <dd>{{ recebimentoDaLinha(linha).procedencia }}</dd>
                </div>
                <div>
                  <dt>Fornecedor</dt>
                  <dd>{{ recebimentoDaLinha(linha).fornecedor?.nome ?? 'Não informado' }}</dd>
                </div>
                <div v-if="veCustos">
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
                  :minimo="LIMITES.QUANTIDADE_MINIMA"
                  :maximo="LIMITES.QUANTIDADE_MAXIMA"
                  obrigatorio
                  :erro="erros[`materias_primas.${indice}.quantidade_utilizada`]"
                  :ajuda="
                    saldoDaLinha(linha) !== null
                      ? `Saldo disponível: ${formatarQuantidade(saldoDaLinha(linha), recebimentoDaLinha(linha)?.materia_prima?.unidade_medida)}`
                      : undefined
                  "
                />
                <div v-if="veCustos" class="calculado">
                  <span class="campo__rotulo">Custo desta linha</span>
                  <strong class="numero">{{ formatarMoeda(custoTotalDaLinha(linha)) }}</strong>
                  <span class="campo__ajuda">quantidade × preço do recebimento</span>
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
                <strong class="alerta__rotulo">Atenção.</strong>
                Este recebimento tem apenas
                {{ formatarQuantidade(saldoDaLinha(linha), recebimentoDaLinha(linha)?.materia_prima?.unidade_medida) }}
                em saldo. Não é possível consumir mais do que entrou.
              </p>
            </div>
            <div class="acoes-das-linhas">
              <button class="botao botao--secundario" type="button" @click="adicionarMateriaPrima">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" /></svg>
                Adicionar matéria-prima
              </button>
              <LerEtiqueta
                uso="lote"
                :data="form.data_fabricacao"
                :lote-id="editandoId"
                :incluidos="recebimentosNoLote"
                @lido="usarEtiqueta"
              />
            </div>
          </div>
        </section>
      </div>
      <div class="resumo">
        <div class="cartao">
          <div class="cartao__corpo pilha pilha--sm">
            <h2>O que este lote vai gerar</h2>
            <p class="texto-secundario">
              Calculado enquanto você digita. Nenhum destes valores é digitado.
            </p>
            <dl class="indicadores">
              <div v-if="veCustos" class="indicador">
                <dt>Custo de matéria-prima</dt>
                <dd class="numero">{{ formatarMoeda(derivados.custoMateriaPrima.value) }}</dd>
              </div>
              <div v-if="veCustos" class="indicador">
                <dt>Custo de matéria-prima por {{ unidadeProduto || 'unidade' }}</dt>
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
              Apurado por medição: quantidade consumida × preço pago no recebimento. Não inclui mão de
              obra nem energia.
            </p>
            <p v-if="derivados.materiaPrimaPrincipal.value" class="composicao texto-secundario">
              Rendimento sobre
              {{ formatarQuantidade(derivados.materiaPrimaPrincipal.value, materiaPrimaPrincipal?.unidade_medida) }}
              de {{ materiaPrimaPrincipal?.nome ?? 'matéria-prima principal' }}
            </p>
            <p v-if="unidadesDivergentes" class="alerta alerta--atencao">
              <strong class="alerta__rotulo">Atenção.</strong>
              O produto é medido em <strong>{{ unidadeProduto }}</strong> e a matéria-prima
              principal em <strong>{{ materiaPrimaPrincipal?.unidade_medida }}</strong>. O
              rendimento só faz sentido entre grandezas comparáveis. Confira se a principal está
              correta.
            </p>
            <ConferenciaDeValores
              v-if="conferencia.pendente.value"
              :avisos="conferencia.avisos.value"
              seletor="#form-lote"
              :acao="acaoConfirmada"
            />
            <div class="resumo__acoes">
              <button class="botao botao--primario botao--bloco" type="submit" :disabled="salvando">
                {{
                  salvando
                    ? 'Salvando…'
                    : conferencia.pendente.value
                      ? acaoConfirmada
                      : editandoId
                        ? 'Salvar alterações'
                        : 'Registrar lote'
                }}
              </button>
              <RouterLink class="botao botao--secundario botao--bloco" :to="{ name: 'lotes' }">
                Cancelar
              </RouterLink>
            </div>
          </div>
        </div>
      </div>
    </form>
  </section>
</template>
<style scoped>
.disposicao {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: var(--espaco-6);
}

.acoes-das-linhas {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-2);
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
  background: var(--branco);
}

.linha--principal {
  border-color: var(--verde-700);
  box-shadow: inset 0 0 0 1px var(--verde-700);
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
  min-height: var(--alvo);
  font-size: var(--tipo-compacto);
  font-weight: 600;
  cursor: pointer;
}

.principal input {
  width: 24px;
  height: 24px;
  accent-color: var(--verde-700);
}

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
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.origem dd {
  margin: 0.1rem 0 0;
  font-size: var(--tipo-rotulo);
}

.calculado {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  justify-content: center;
}

.calculado strong {
  font-size: var(--tipo-subtitulo);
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
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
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
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
}

.indicador dd {
  margin: 0;
  font-size: var(--tipo-subtitulo);
  font-stretch: var(--largura-titulo);
  font-weight: 720;
  color: var(--cinza-900);
}

.composicao {
  font-size: var(--tipo-meta);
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

@media (max-width: 700px) {
  .grade--2,
  .grade--3 {
    grid-template-columns: minmax(0, 1fr);
  }

  .linha__topo {
    flex-wrap: wrap;
  }
}
</style>
