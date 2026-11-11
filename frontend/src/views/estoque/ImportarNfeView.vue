<script setup>
import { computed, nextTick, ref } from 'vue'

import { buscarMateriasPrimas, opcaoDeMateriaPrima } from '@/api/busca'
import { recebimentosApi } from '@/api/estoque'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import ImprimirEtiquetas from '@/components/etiquetas/ImprimirEtiquetas.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import LinkVoltar from '@/components/ui/LinkVoltar.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import { useAlteracoesPendentes } from '@/composables/useAlteracoesPendentes'
import { useEscolhidas } from '@/composables/useEscolhidas'
import { formatarData, formatarMoeda, formatarQuantidade } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'

const buscarMateriasPrimasAtivas = buscarMateriasPrimas(() => ({ ativos: true }))
const materiasPrimas = useEscolhidas(buscarMateriasPrimasAtivas, opcaoDeMateriaPrima)

const entrada = ref(null)
const arrastando = ref(false)
const lendo = ref(false)
const erroArquivo = ref('')

const previa = ref(null)
const form = ref(null)
const erros = ref({})
const erroGeral = ref('')
const salvando = ref(false)
const conferencia = ref(null)

const criados = ref([])
const resultadoDaImportacao = ref('')
const tituloDoResultado = ref(null)
const imprimindo = ref(false)
const etiquetasDaNota = computed(() =>
  criados.value
    .filter((recebimento) => recebimento.acoes?.etiqueta)
    .map((recebimento) => ({
      id: recebimento.id,
      codigo: recebimento.codigo,
      nome: recebimento.materia_prima?.nome ?? '',
    })),
)

const { marcarComoSalvo } = useAlteracoesPendentes(() => form.value)

const arredondar = (valor, casas = 4) => Math.round(valor * 10 ** casas) / 10 ** casas

function montarFormulario(dados) {
  form.value = {
    data_recebimento: LIMITES.HOJE,
    procedencia: dados.procedencia_sugerida,
    cadastrar_fornecedor: true,
    itens: dados.itens.map((item, indice) => ({
      chave: indice,
      incluir: true,
      materia_prima_id: item.materia_prima_sugerida ?? '',
      fator: '',
      numero_lote: item.lote ?? '',
      data_validade: item.data_validade ?? '',
    })),
  }
}

async function lerArquivo(arquivo) {
  if (!arquivo) return
  erroArquivo.value = ''
  lendo.value = true

  try {
    const dados = await recebimentosApi.lerNfe(arquivo)
    await materiasPrimas.carregar(dados.itens.map((item) => item.materia_prima_sugerida))
    previa.value = dados
    montarFormulario(dados)
    await nextTick()
    conferencia.value?.focus()
  } catch (erro) {
    erroArquivo.value =
      errosDeValidacao(erro).arquivo ?? mensagemDeErro(erro, 'Não foi possível ler a nota agora.')
  } finally {
    lendo.value = false
    if (entrada.value) entrada.value.value = ''
  }
}

function aoSoltar(evento) {
  arrastando.value = false
  lerArquivo(evento.dataTransfer?.files?.[0])
}

function recomecar() {
  previa.value = null
  form.value = null
  erros.value = {}
  erroGeral.value = ''
}

function materiaPrimaDoItem(linha) {
  return materiasPrimas.registro(linha.materia_prima_id)
}

function precisaConverter(indice) {
  const materiaPrima = materiaPrimaDoItem(form.value.itens[indice])
  if (!materiaPrima) return false
  return previa.value.itens[indice].unidade_equivalente !== materiaPrima.unidade_medida
}

function fatorDoItem(indice) {
  return precisaConverter(indice) ? Number(form.value.itens[indice].fator) : 1
}

function conversao(indice) {
  const item = previa.value.itens[indice]
  const materiaPrima = materiaPrimaDoItem(form.value.itens[indice])
  const fator = fatorDoItem(indice)
  if (!materiaPrima || !(fator > 0)) return null

  return {
    quantidade: arredondar(item.quantidade * fator),
    custo: item.valor_unitario === undefined ? null : arredondar(item.valor_unitario / fator),
    unidade: materiaPrima.unidade_medida,
  }
}

const itensIncluidos = computed(() =>
  form.value ? form.value.itens.map((linha, indice) => ({ linha, indice })).filter(({ linha }) => linha.incluir) : [],
)

function observacaoDoItem(indice) {
  const item = previa.value.itens[indice]
  const partes = [
    `Importado da ${previa.value.nota.documento_fiscal}, item ${item.item}: ${formatarQuantidade(item.quantidade, item.unidade)}.`,
  ]
  if (precisaConverter(indice)) {
    partes.push(`Conversão: 1 ${item.unidade} = ${formatarQuantidade(fatorDoItem(indice), conversao(indice)?.unidade)}.`)
  }
  return partes.join(' ')
}

function validar() {
  const encontrados = {}
  if (!form.value.data_recebimento) encontrados.data_recebimento = 'Informe a data do recebimento.'
  if (!form.value.procedencia.trim()) encontrados.procedencia = 'Informe a procedência.'
  if (!itensIncluidos.value.length) encontrados.itens = 'Marque pelo menos um item para registrar.'

  for (const { linha, indice } of itensIncluidos.value) {
    if (!linha.materia_prima_id) encontrados[`${indice}.materia_prima_id`] = 'Escolha a matéria-prima.'
    if (!linha.numero_lote.trim()) encontrados[`${indice}.numero_lote`] = 'Informe o lote do fornecedor.'
    if (precisaConverter(indice) && !(Number(linha.fator) > 0)) {
      encontrados[`${indice}.fator`] = 'Informe quanto vem em cada unidade da nota.'
    }
  }

  erros.value = encontrados
  return Object.keys(encontrados).length === 0
}

async function focarPrimeiroErro() {
  await nextTick()
  document.querySelector('#conteudo [aria-invalid="true"]')?.focus()
}

function errosDoServidor(erro, enviados) {
  const mapeados = {}
  for (const [campo, mensagem] of Object.entries(errosDeValidacao(erro))) {
    const item = /^itens\.(\d+)\.(\w+)$/.exec(campo)
    if (item) {
      mapeados[`${enviados[Number(item[1])]}.${item[2]}`] = mensagem
    } else {
      mapeados[campo.replace(/^fornecedor_novo\..*/, 'fornecedor')] = mensagem
    }
  }
  return mapeados
}

async function registrar() {
  erroGeral.value = ''
  if (!validar()) {
    focarPrimeiroErro()
    return
  }

  const enviados = itensIncluidos.value.map(({ indice }) => indice)
  const fornecedor = previa.value.fornecedor
  const dados = {
    fornecedor_id: fornecedor.cadastrado?.id ?? null,
    fornecedor_novo:
      !fornecedor.cadastrado && form.value.cadastrar_fornecedor
        ? { nome: fornecedor.nome, documento: fornecedor.documento, contato: fornecedor.telefone || null }
        : null,
    documento_fiscal: previa.value.nota.documento_fiscal,
    chave_nfe: previa.value.nota.chave,
    data_recebimento: form.value.data_recebimento,
    leitura: previa.value.leitura,
    itens: itensIncluidos.value.map(({ linha, indice }) => ({
      indice,
      materia_prima_id: linha.materia_prima_id,
      numero_lote: linha.numero_lote,
      procedencia: form.value.procedencia,
      quantidade_recebida: conversao(indice).quantidade,
      ...(conversao(indice).custo === null ? {} : { custo_unitario: conversao(indice).custo }),
      data_validade: linha.data_validade || null,
      observacoes: observacaoDoItem(indice),
    })),
  }

  salvando.value = true
  try {
    const resposta = await recebimentosApi.importarNfe(dados)
    marcarComoSalvo()
    criados.value = resposta.data
    resultadoDaImportacao.value = resposta.mensagem
    await nextTick()
    tituloDoResultado.value?.focus()
  } catch (erro) {
    erros.value = errosDoServidor(erro, enviados)
    erroGeral.value = erros.value.leitura
      ?? (Object.keys(erros.value).length
        ? 'Revise os campos destacados.'
        : mensagemDeErro(erro, 'Não foi possível registrar os recebimentos.'))
    focarPrimeiroErro()
  } finally {
    salvando.value = false
  }
}
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <LinkVoltar :para="{ name: 'recebimentos' }">Recebimentos</LinkVoltar>
      <h1>Importar nota fiscal</h1>
      <p class="texto-secundario">
        Os itens da NF-e viram recebimentos já preenchidos. Você só confere, liga cada item a uma
        matéria-prima e completa o que a nota não traz.
      </p>
      <ComoFunciona topico="importar-nota-fiscal">
        <p>
          Cada item da nota vira um recebimento. Quando a nota informa mais de um lote do fornecedor
          no mesmo item, cada lote vira um recebimento separado. Nada entra no estoque antes de você
          salvar.
        </p>
        <p>
          Depois de salvar, cada recebimento já tem o seu código, e o botão Imprimir etiquetas imprime
          as etiquetas de todos de uma vez. Cole cada etiqueta no palete, na pilha ou na caixa do lote
          certo.
        </p>
      </ComoFunciona>
    </header>

    <div v-if="criados.length" class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <h2 ref="tituloDoResultado" tabindex="-1">{{ resultadoDaImportacao }}</h2>
        <p class="texto-secundario">
          Cada lote do fornecedor informado na nota virou um recebimento, com a sua própria etiqueta para colar no
          palete, na pilha ou na caixa.
        </p>
        <div class="tabela-area">
          <table class="tabela">
            <thead>
              <tr>
                <th scope="col">Código</th>
                <th scope="col">Matéria-prima</th>
                <th scope="col">Lote do fornecedor</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="recebimento in criados" :key="recebimento.id">
                <td><strong class="numero">{{ recebimento.codigo }}</strong></td>
                <td>{{ recebimento.materia_prima?.nome }}</td>
                <td class="numero">{{ recebimento.numero_lote }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="acoes">
          <RouterLink class="botao botao--secundario" :to="{ name: 'recebimentos' }">Ver recebimentos</RouterLink>
          <button v-if="etiquetasDaNota.length" class="botao botao--primario" type="button" @click="imprimindo = true">
            Imprimir etiquetas ({{ etiquetasDaNota.length }})
          </button>
        </div>
      </div>
      <ImprimirEtiquetas
        :aberto="imprimindo"
        tipo="recebimentos"
        :registros="etiquetasDaNota"
        @fechar="imprimindo = false"
      />
    </div>

    <div v-else-if="!previa" class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <label
          class="arquivo"
          :class="{ 'arquivo--arrastando': arrastando, 'arquivo--lendo': lendo }"
          @dragover.prevent="arrastando = true"
          @dragleave="arrastando = false"
          @drop.prevent="aoSoltar"
        >
          <input
            ref="entrada"
            class="arquivo__entrada"
            type="file"
            accept=".xml,text/xml,application/xml"
            :disabled="lendo"
            :aria-describedby="erroArquivo ? 'erro-arquivo ajuda-arquivo' : 'ajuda-arquivo'"
            @change="lerArquivo($event.target.files?.[0])"
          />
          <svg viewBox="0 0 24 24" width="32" height="32" aria-hidden="true">
            <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13l2 2 4-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
          <span class="arquivo__titulo">{{ lendo ? 'Lendo a nota…' : 'Escolha o arquivo XML da nota' }}</span>
          <span class="arquivo__apoio">ou arraste o arquivo para cá</span>
        </label>
        <p id="ajuda-arquivo" class="texto-secundario">
          É o arquivo terminado em .xml que o fornecedor envia por e-mail junto com o PDF da nota.
          O PDF não serve, porque não traz os dados num formato que o sistema consiga ler.
        </p>
        <p v-if="erroArquivo" id="erro-arquivo" class="alerta alerta--erro" role="alert">{{ erroArquivo }}</p>
      </div>
    </div>

    <form v-else class="pilha pilha--md" novalidate @submit.prevent="registrar">
      <ResumoErros v-if="erroGeral" :erros="erros" :mensagem="erroGeral" />

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="nota__topo">
            <h2 ref="conferencia" tabindex="-1">{{ previa.nota.documento_fiscal }}</h2>
            <button class="botao-link" type="button" @click="recomecar">Escolher outro arquivo</button>
          </div>

          <dl class="nota">
            <div>
              <dt>{{ previa.nota.emitida_pela_empresa ? 'Remetente' : 'Fornecedor' }}</dt>
              <dd>
                {{ previa.fornecedor.nome }}
                <span class="texto-secundario numero">{{ previa.fornecedor.documento }}</span>
              </dd>
            </div>
            <div v-if="previa.nota.data_emissao">
              <dt>Emissão</dt>
              <dd>{{ formatarData(previa.nota.data_emissao) }}</dd>
            </div>
            <div>
              <dt>Itens na nota</dt>
              <dd>{{ previa.itens.length }}</dd>
            </div>
          </dl>

          <p v-if="previa.ja_importada" class="alerta alerta--atencao" role="alert">
            <strong class="alerta__rotulo">Atenção.</strong>
            Esta nota já foi importada em {{ previa.ja_importada.em }}
            ({{ previa.ja_importada.recebimentos }}
            {{ previa.ja_importada.recebimentos === 1 ? 'recebimento' : 'recebimentos' }}). Registrar de
            novo duplica o estoque.
          </p>
          <p v-for="aviso in previa.avisos" :key="aviso" class="alerta alerta--atencao">
            <strong class="alerta__rotulo">Atenção.</strong>
            {{ aviso }}
          </p>

          <p v-if="previa.fornecedor.cadastrado" class="texto-secundario">
            Fornecedor já cadastrado como <strong>{{ previa.fornecedor.cadastrado.nome }}</strong>.
          </p>
          <label v-else class="marcar">
            <input v-model="form.cadastrar_fornecedor" type="checkbox" />
            <span>
              Cadastrar <strong>{{ previa.fornecedor.nome }}</strong> como fornecedor, com os dados da nota.
              <span class="texto-secundario">Sem isso, os recebimentos ficam sem fornecedor e a rastreabilidade perde a origem.</span>
            </span>
          </label>
          <p v-if="erros.fornecedor" class="campo__erro">{{ erros.fornecedor }}</p>

          <div class="grade">
            <CampoTexto
              v-model="form.data_recebimento"
              rotulo="Data do recebimento"
              tipo="date"
              obrigatorio
              :minimo="LIMITES.DATA_MINIMA"
              :maximo="LIMITES.HOJE"
              :erro="erros.data_recebimento"
              ajuda="O dia em que a mercadoria chegou, que pode ser depois da emissão."
            />
            <CampoTexto
              v-model="form.procedencia"
              rotulo="Procedência"
              obrigatorio
              :limite-caracteres="LIMITES.PROCEDENCIA"
              :erro="erros.procedencia"
              ajuda="Vale para todos os itens. Troque pela fazenda, se souber."
            />
          </div>
        </div>
      </div>

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Itens da nota</h2>
            <p class="texto-secundario">
              Desmarque o que não é matéria-prima, como frete ou material de escritório.
            </p>
          </div>
          <p v-if="erros.itens" class="alerta alerta--erro" role="alert">{{ erros.itens }}</p>

          <ol class="itens">
            <li
              v-for="(linha, indice) in form.itens"
              :key="linha.chave"
              class="item"
              :class="{ 'item--fora': !linha.incluir }"
            >
              <div class="item__topo">
                <label class="marcar">
                  <input v-model="linha.incluir" type="checkbox" />
                  <span>
                    <strong>{{ previa.itens[indice].descricao }}</strong>
                    <span class="texto-secundario item__nota">
                      Na nota: {{ formatarQuantidade(previa.itens[indice].quantidade, previa.itens[indice].unidade) }}<template
                        v-if="previa.itens[indice].valor_unitario !== undefined"
                      >
                        a {{ formatarMoeda(previa.itens[indice].valor_unitario) }},
                        total de {{ formatarMoeda(previa.itens[indice].valor_total) }}</template>
                    </span>
                  </span>
                </label>
              </div>

              <div v-if="linha.incluir" class="item__campos">
                <CampoBusca
                  v-model="linha.materia_prima_id"
                  rotulo="Matéria-prima"
                  obrigatorio
                  placeholder="Digite o nome"
                  :buscar="buscarMateriasPrimasAtivas"
                  :opcao-atual="materiasPrimas.opcao(linha.materia_prima_id)"
                  :erro="erros[`${indice}.materia_prima_id`]"
                  :ajuda="
                    linha.materia_prima_id && linha.materia_prima_id === previa.itens[indice].materia_prima_sugerida
                      ? 'Sugerida pela descrição da nota. Confira.'
                      : ''
                  "
                  @escolher="materiasPrimas.guardar"
                />
                <CampoTexto
                  v-if="precisaConverter(indice)"
                  v-model="linha.fator"
                  :rotulo="`Quantos ${materiaPrimaDoItem(linha).unidade_medida} vêm em 1 ${previa.itens[indice].unidade}?`"
                  tipo="number"
                  passo="0.0001"
                  inputmode="decimal"
                  minimo="0"
                  obrigatorio
                  :erro="erros[`${indice}.fator`] ?? erros[`${indice}.quantidade_recebida`] ?? erros[`${indice}.custo_unitario`]"
                />
                <CampoTexto
                  v-model="linha.numero_lote"
                  rotulo="Lote do fornecedor"
                  obrigatorio
                  :limite-caracteres="LIMITES.NUMERO_LOTE"
                  :erro="erros[`${indice}.numero_lote`]"
                  :ajuda="
                    previa.itens[indice].lote
                      ? 'Veio na nota.'
                      : 'A nota não traz o lote. Copie da embalagem ou da etiqueta do fornecedor.'
                  "
                />
                <CampoTexto
                  v-model="linha.data_validade"
                  rotulo="Validade"
                  tipo="date"
                  :minimo="form.data_recebimento || LIMITES.DATA_MINIMA"
                  :maximo="LIMITES.DATA_MAXIMA"
                  :erro="erros[`${indice}.data_validade`]"
                  :ajuda="previa.itens[indice].data_validade ? 'Veio na nota.' : 'Opcional. Habilita o alerta de vencimento.'"
                />
                <p v-if="conversao(indice)" class="item__resultado">
                  Entra no estoque:
                  <strong class="numero">{{ formatarQuantidade(conversao(indice).quantidade, conversao(indice).unidade) }}</strong><template
                    v-if="conversao(indice).custo !== null"
                  >
                    a <strong class="numero">{{ formatarMoeda(conversao(indice).custo) }}</strong> por
                    {{ conversao(indice).unidade }}</template>.
                </p>
              </div>
            </li>
          </ol>
        </div>
      </div>

      <div class="acoes">
        <p class="texto-secundario" aria-live="polite">
          {{
            itensIncluidos.length === 1
              ? 'Será registrado 1 recebimento.'
              : `Serão registrados ${itensIncluidos.length} recebimentos.`
          }}
        </p>
        <button class="botao botao--primario" type="submit" :disabled="salvando || !itensIncluidos.length">
          {{ salvando ? 'Registrando…' : 'Registrar recebimentos' }}
        </button>
      </div>
    </form>
  </section>
</template>

<style scoped>
.arquivo {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.35rem;
  padding: 2.25rem 1rem;
  border: 2px dashed var(--cinza-300);
  border-radius: var(--raio);
  background: var(--cinza-50);
  color: var(--verde-700);
  text-align: center;
  cursor: pointer;
}

.arquivo:hover,
.arquivo--arrastando {
  border-color: var(--verde-500);
  background: var(--verde-100);
}

.arquivo:focus-within {
  outline: 3px solid var(--verde-500);
  outline-offset: 2px;
}

.arquivo--lendo {
  cursor: progress;
  opacity: 0.75;
}

.arquivo__entrada {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
}

.arquivo__titulo {
  font-weight: 600;
  color: var(--cinza-900);
}

.arquivo__apoio {
  font-size: var(--tipo-rotulo);
  color: var(--cinza-500);
}

.nota__topo {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem 1rem;
}

.nota__topo h2:focus {
  outline: none;
}

.nota {
  display: grid;
  grid-template-columns: minmax(0, 2fr) repeat(2, minmax(0, 1fr));
  gap: 1rem;
  margin: 0;
}

.nota dt {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.nota dd {
  display: flex;
  flex-direction: column;
  margin: 0;
  font-weight: 600;
}

.nota dd .texto-secundario {
  font-weight: 400;
  font-size: var(--tipo-rotulo);
}

.marcar {
  display: flex;
  align-items: flex-start;
  gap: 0.6rem;
  cursor: pointer;
}

.marcar input {
  flex-shrink: 0;
  width: 1.15rem;
  height: 1.15rem;
  margin-top: 0.2rem;
  accent-color: var(--verde-700);
}

.marcar > span {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.grade {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
  gap: 1rem;
}

.itens {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.item {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  padding: 1rem 1.1rem;
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  background: var(--branco);
}

.item--fora {
  background: var(--cinza-50);
}

.item--fora strong {
  color: var(--cinza-500);
  text-decoration: line-through;
}

.item__nota {
  font-size: var(--tipo-rotulo);
}

.item__campos {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
  gap: 1rem;
  padding-left: 1.75rem;
}

.item__resultado {
  grid-column: 1 / -1;
  padding: 0.6rem 0.8rem;
  border-radius: var(--raio-sm);
  background: var(--verde-100);
  color: var(--verde-900);
  font-size: var(--tipo-compacto);
}

.acoes {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 0.75rem 1rem;
}

@media (max-width: 760px) {
  .nota,
  .grade {
    grid-template-columns: 1fr;
  }

  .item__campos {
    padding-left: 0;
  }

  .acoes .botao {
    width: 100%;
  }
}
</style>
