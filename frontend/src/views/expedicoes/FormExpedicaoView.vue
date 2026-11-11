<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'

import { buscarClientes, buscarLotes, opcaoDeCliente, opcaoDeLote } from '@/api/busca'
import { expedicoesApi } from '@/api/expedicoes'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import LerEtiqueta from '@/components/etiquetas/LerEtiqueta.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import LinkVoltar from '@/components/ui/LinkVoltar.vue'
import { useAlteracoesPendentes } from '@/composables/useAlteracoesPendentes'
import { useEscolhidas } from '@/composables/useEscolhidas'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { diasAte, LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useAvisosStore } from '@/stores/avisos'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const auth = useAuthStore()
const editando = computed(() => props.id !== null)

const carregando = ref(false)
const salvando = ref(false)
const erroGeral = ref('')
const erros = ref({})
const formulario = ref(null)

let proximaChave = 1
const novaLinha = () => ({ chave: proximaChave++, lote_id: '', quantidade: '' })

const form = ref({
  cliente_id: '',
  data_expedicao: LIMITES.HOJE,
  documento_fiscal: '',
  observacoes: '',
  itens: [novaLinha()],
})

const { marcarComoSalvo } = useAlteracoesPendentes(() => form.value)

const buscarClientesAtivos = buscarClientes(() => ({ ativos: true }))
const clientes = useEscolhidas(buscarClientesAtivos, opcaoDeCliente)

const filtrosDeLote = () => ({
  com_saldo: true,
  validos_em: form.value.data_expedicao,
  expedicao_id: props.id ?? undefined,
})
const buscarLotesDisponiveis = buscarLotes(filtrosDeLote)
const lotes = useEscolhidas(buscarLotesDisponiveis, opcaoDeLote)

const buscasPorLinha = new Map()

function buscarLotesDaLinha(item) {
  if (!buscasPorLinha.has(item.chave)) {
    buscasPorLinha.set(
      item.chave,
      buscarLotes(() => ({
        ...filtrosDeLote(),
        excluir: form.value.itens
          .filter((outro) => outro.chave !== item.chave)
          .map((outro) => outro.lote_id)
          .filter(Boolean),
      })),
    )
  }
  return buscasPorLinha.get(item.chave)
}

const disponiveis = ref({ total: null, vencidos: 0 })
let pedidoDeContagem = 0

async function contarLotes() {
  const numero = ++pedidoDeContagem
  try {
    const resposta = await buscarLotesDisponiveis('', { limite: 1 })
    if (numero === pedidoDeContagem) disponiveis.value = { total: resposta.total, vencidos: resposta.vencidos }
  } catch {
    if (numero === pedidoDeContagem) disponiveis.value = { total: null, vencidos: 0 }
  }
}

watch(() => form.value.data_expedicao, contarLotes)

const vencidoNaData = (lote) =>
  Boolean(lote?.data_validade && form.value.data_expedicao && lote.data_validade < form.value.data_expedicao)

function diasParaVencer(lote) {
  return diasAte(lote?.data_validade)
}

function detalheDoLote(item) {
  const lote = lotes.registro(item.lote_id)
  if (!lote) return ''
  const partes = [`Fabricado em ${formatarData(lote.data_fabricacao)}`]
  if (lote.data_validade) partes.push(`vence em ${formatarData(lote.data_validade)}`)
  partes.push(`${formatarQuantidade(lote.saldo, lote.unidade_medida)} disponíveis`)
  return partes.join(', ')
}

function loteVencido(item) {
  return vencidoNaData(lotes.registro(item.lote_id))
}

function venceLogo(item) {
  const lote = lotes.registro(item.lote_id)
  if (!lote || vencidoNaData(lote)) return false
  const dias = diasParaVencer(lote)
  return dias !== null && dias <= 30
}

function adicionarLinha() {
  form.value.itens.push(novaLinha())
}

const lotesNaExpedicao = computed(() => form.value.itens.map((item) => item.lote_id).filter(Boolean))

async function usarEtiqueta({ registro }) {
  lotes.guardarRegistro(registro)
  let item = form.value.itens.find((linha) => !linha.lote_id)
  if (!item) {
    adicionarLinha()
    item = form.value.itens.at(-1)
  }
  item.lote_id = registro.id
  await nextTick()
  document.querySelector(`[data-item="${item.chave}"] .linha__quantidade input`)?.focus()
}

function removerLinha(indice) {
  form.value.itens.splice(indice, 1)
  if (!form.value.itens.length) form.value.itens.push(novaLinha())
}

function validar() {
  const encontrados = {}
  if (!form.value.cliente_id) encontrados.cliente_id = 'Escolha o cliente que recebeu a mercadoria.'
  if (!form.value.data_expedicao) encontrados.data_expedicao = 'Informe a data da expedição.'

  form.value.itens.forEach((item, i) => {
    const lote = lotes.registro(item.lote_id)
    const quantidade = Number(item.quantidade)
    if (!lote) encontrados[`itens.${i}.lote_id`] = 'Escolha o lote.'
    if (!(quantidade > 0)) encontrados[`itens.${i}.quantidade`] = 'Informe uma quantidade maior que zero.'
    else if (lote && quantidade > Number(lote.saldo)) {
      encontrados[`itens.${i}.quantidade`] = `O lote tem ${formatarQuantidade(lote.saldo, lote.unidade_medida)} disponíveis.`
    }
  })

  erros.value = encontrados
  return Object.keys(encontrados).length === 0
}

async function focarPrimeiroErro() {
  await nextTick()
  formulario.value?.querySelector('[aria-invalid="true"]')?.focus()
}

async function salvar() {
  erroGeral.value = ''
  if (!validar()) {
    erroGeral.value = 'Revise os campos destacados.'
    focarPrimeiroErro()
    return
  }

  salvando.value = true
  const dados = {
    cliente_id: form.value.cliente_id,
    data_expedicao: form.value.data_expedicao,
    documento_fiscal: form.value.documento_fiscal,
    observacoes: form.value.observacoes,
    itens: form.value.itens.map((item) => ({ lote_id: item.lote_id, quantidade: item.quantidade })),
  }

  try {
    const expedicao = editando.value
      ? await expedicoesApi.atualizar(props.id, dados)
      : await expedicoesApi.criar(dados)
    marcarComoSalvo()
    useAvisosStore().avisar(editando.value ? 'Expedição atualizada.' : 'Expedição registrada.')
    router.push({ name: 'expedicoes.detalhe', params: { id: expedicao.id } })
  } catch (erro) {
    erros.value = errosDeValidacao(erro)
    erroGeral.value = Object.keys(erros.value).length
      ? 'Revise os campos destacados.'
      : mensagemDeErro(erro, 'Não foi possível salvar a expedição.')
    focarPrimeiroErro()
  } finally {
    salvando.value = false
  }
}

async function carregarParaEdicao() {
  carregando.value = true
  try {
    const expedicao = await expedicoesApi.obter(props.id)
    clientes.guardarRegistro(expedicao.cliente)
    await lotes.carregar(expedicao.itens.map((item) => item.lote_id))
    form.value = {
      cliente_id: expedicao.cliente_id,
      data_expedicao: expedicao.data_expedicao,
      documento_fiscal: expedicao.documento_fiscal ?? '',
      observacoes: expedicao.observacoes ?? '',
      itens: expedicao.itens.map((item) => ({
        chave: proximaChave++,
        lote_id: item.lote_id,
        quantidade: String(Number(item.quantidade)),
      })),
    }
    marcarComoSalvo()
  } catch (erro) {
    erroGeral.value = mensagemDeErro(erro, 'Não foi possível carregar a expedição.')
  } finally {
    carregando.value = false
  }
}

onMounted(async () => {
  if (editando.value) await carregarParaEdicao()
  contarLotes()
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <LinkVoltar :para="editando ? { name: 'expedicoes.detalhe', params: { id } } : { name: 'expedicoes' }">
        {{ editando ? 'Voltar à expedição' : 'Expedições' }}
      </LinkVoltar>
      <h1>{{ editando ? 'Editar expedição' : 'Registrar expedição' }}</h1>
      <p class="texto-secundario">
        Informe o cliente e os lotes que saíram. O saldo de cada lote é conferido na hora de salvar.
      </p>
      <ComoFunciona topico="registrar-expedicao">
        <p>
          A expedição é o último dos três registros: diz para qual cliente foi cada lote. É por ela
          que, num recall, se sabe quem avisar.
        </p>
        <p>
          Para acrescentar um lote sem erro, toque em Ler etiqueta e aponte a câmera para a etiqueta
          do lote, nas caixas ou no palete. Sem câmera, digite o código impresso embaixo do QR Code.
        </p>
      </ComoFunciona>
    </header>

    <EstadoCarregando v-if="carregando" forma="pagina" rotulo="Carregando a expedição…" />

    <form v-else ref="formulario" class="pilha pilha--md" novalidate @submit.prevent="salvar">
      <ResumoErros v-if="erroGeral" :erros="erros" :mensagem="erroGeral" />

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Destino</h2>
          <div class="grade">
            <CampoBusca
              v-model="form.cliente_id"
              class="grade__larga"
              rotulo="Cliente"
              obrigatorio
              placeholder="Digite o nome, a cidade ou o CNPJ"
              :buscar="buscarClientesAtivos"
              :opcao-atual="clientes.opcao(form.cliente_id)"
              :erro="erros.cliente_id"
              :ajuda="
                auth.pode('cadastros.gerenciar')
                  ? 'Não está na lista? Cadastre em Cadastros, Clientes.'
                  : 'Não está na lista? Peça ao gerente para cadastrar o cliente.'
              "
              @escolher="clientes.guardar"
            />
            <CampoTexto
              v-model="form.data_expedicao"
              rotulo="Data da expedição"
              tipo="date"
              obrigatorio
              :minimo="LIMITES.DATA_MINIMA"
              :maximo="LIMITES.HOJE"
              :erro="erros.data_expedicao"
            />
            <CampoTexto
              v-model="form.documento_fiscal"
              rotulo="Nota fiscal"
              :limite-caracteres="60"
              :erro="erros.documento_fiscal"
              ajuda="Opcional, por exemplo NF 004521"
            />
          </div>
        </div>
      </div>

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="topo-itens">
            <h2>Lotes expedidos</h2>
            <p class="texto-secundario">
              A lista mostra só lotes com saldo, do que vence primeiro para o último.
            </p>
          </div>

          <p v-if="disponiveis.total === 0" class="alerta alerta--info">
            Nenhum lote com saldo disponível nesta data. Registre a produção antes de expedir.
          </p>
          <p v-if="disponiveis.vencidos" class="texto-secundario">
            {{ disponiveis.vencidos }} {{ disponiveis.vencidos === 1 ? 'lote com saldo está vencido' : 'lotes com saldo estão vencidos' }}
            nesta data e não {{ disponiveis.vencidos === 1 ? 'aparece' : 'aparecem' }} na lista.
            <RouterLink :to="{ name: 'estoque', query: { aba: 'produto' } }">Ver no estoque</RouterLink>
          </p>

          <p v-if="erros.itens" class="alerta alerta--erro" role="alert">{{ erros.itens }}</p>

          <ol class="linhas">
            <li v-for="(item, indice) in form.itens" :key="item.chave" :data-item="item.chave" class="linha">
              <CampoBusca
                v-model="item.lote_id"
                class="linha__lote"
                :rotulo="`Lote ${indice + 1}`"
                placeholder="Digite o código do lote ou o produto"
                :buscar="buscarLotesDaLinha(item)"
                :opcao-atual="lotes.opcao(item.lote_id)"
                :erro="erros[`itens.${indice}.lote_id`]"
                :ajuda="detalheDoLote(item)"
                @escolher="lotes.guardar"
              />
              <CampoTexto
                v-model="item.quantidade"
                class="linha__quantidade"
                rotulo="Quantidade"
                tipo="number"
                passo="0.0001"
                minimo="0"
                :maximo="lotes.registro(item.lote_id)?.saldo"
                inputmode="decimal"
                :erro="erros[`itens.${indice}.quantidade`]"
              />
              <button
                class="botao botao--secundario linha__remover"
                type="button"
                :disabled="form.itens.length === 1"
                :aria-label="`Remover lote ${indice + 1}`"
                @click="removerLinha(indice)"
              >
                Remover
              </button>
              <p v-if="loteVencido(item)" class="alerta alerta--atencao linha__alerta">
                <strong class="alerta__rotulo">Atenção.</strong>
                Este lote venceu em {{ formatarData(lotes.registro(item.lote_id).data_validade) }}, antes da
                data da expedição. Produto vencido não pode ser expedido.
              </p>
              <p v-else-if="venceLogo(item)" class="linha__aviso">
                Este lote vence em menos de 30 dias.
              </p>
            </li>
          </ol>

          <div class="acoes-das-linhas">
            <button class="botao botao--secundario" type="button" @click="adicionarLinha">
              <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" /></svg>
              Adicionar lote
            </button>
            <LerEtiqueta
              uso="expedicao"
              :data="form.data_expedicao"
              :expedicao-id="props.id ?? null"
              :incluidos="lotesNaExpedicao"
              @lido="usarEtiqueta"
            />
          </div>
        </div>
      </div>

      <div class="cartao">
        <div class="cartao__corpo">
          <CampoTexto
            v-model="form.observacoes"
            rotulo="Observações"
            multilinha
            :limite-caracteres="LIMITES.TEXTO_LONGO"
            :erro="erros.observacoes"
          />
        </div>
      </div>

      <div class="acoes">
        <button class="botao botao--primario" type="submit" :disabled="salvando">
          {{ salvando ? 'Salvando…' : editando ? 'Salvar alterações' : 'Registrar expedição' }}
        </button>
      </div>
    </form>
  </section>
</template>

<style scoped>
.grade {
  display: grid;
  grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr);
  gap: 1rem;
}

.acoes-das-linhas {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-2);
}

.topo-itens {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.linhas {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.linha {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 11rem auto;
  align-items: start;
  gap: 1rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid var(--cinza-100);
}

.linha__remover {
  margin-top: 1.6rem;
}

.linha__aviso,
.linha__alerta {
  grid-column: 1 / -1;
}

.linha__aviso {
  margin: -0.5rem 0 0;
  font-size: var(--tipo-rotulo);
  color: var(--laranja-600);
}

.acoes {
  display: flex;
  justify-content: flex-end;
}

@media (max-width: 860px) {
  .grade {
    grid-template-columns: 1fr;
  }

  .linha {
    grid-template-columns: 1fr;
  }

  .linha__remover {
    margin-top: 0;
    justify-self: start;
  }

  .acoes .botao {
    width: 100%;
  }
}
</style>
