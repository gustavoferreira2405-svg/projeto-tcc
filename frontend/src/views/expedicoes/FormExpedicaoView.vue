<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { clientesApi } from '@/api/cadastros'
import { expedicoesApi, produtoAcabadoApi } from '@/api/expedicoes'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import LinkVoltar from '@/components/ui/LinkVoltar.vue'
import { useAlteracoesPendentes } from '@/composables/useAlteracoesPendentes'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAvisosStore } from '@/stores/avisos'

const props = defineProps({
  id: { type: [String, Number], default: null },
})

const router = useRouter()
const editando = computed(() => props.id !== null)

const clientes = ref([])
const lotesDisponiveis = ref([])
const carregando = ref(true)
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

const opcoesCliente = computed(() =>
  clientes.value
    .filter((c) => c.ativo || c.id === form.value.cliente_id)
    .map((c) => ({ valor: c.id, rotulo: c.localidade ? `${c.nome} (${c.localidade})` : c.nome })),
)

const lotePorId = computed(() => Object.fromEntries(lotesDisponiveis.value.map((l) => [l.id, l])))

const vencidoNaData = (lote) =>
  Boolean(lote.data_validade && form.value.data_expedicao && lote.data_validade < form.value.data_expedicao)

const lotesExpediveis = computed(() => lotesDisponiveis.value.filter((l) => !vencidoNaData(l)))
const lotesVencidos = computed(() => lotesDisponiveis.value.length - lotesExpediveis.value.length)

function opcoesDoLote(indice) {
  const usadosEmOutrasLinhas = new Set(
    form.value.itens.filter((_, i) => i !== indice).map((item) => Number(item.lote_id)).filter(Boolean),
  )

  return lotesExpediveis.value
    .filter((l) => !usadosEmOutrasLinhas.has(l.id))
    .map((l) => ({
      valor: l.id,
      rotulo: `${l.codigo_lote} · ${l.produto.nome} · ${formatarQuantidade(l.saldo, l.unidade_medida)} disponíveis`,
    }))
}

function detalheDoLote(item) {
  const lote = lotePorId.value[Number(item.lote_id)]
  if (!lote) return ''
  const partes = [`Fabricado em ${formatarData(lote.data_fabricacao)}`]
  if (lote.data_validade) partes.push(`vence em ${formatarData(lote.data_validade)}`)
  return partes.join(', ')
}

function venceLogo(item) {
  const lote = lotePorId.value[Number(item.lote_id)]
  if (!lote?.data_validade || vencidoNaData(lote)) return false
  return lote.dias_para_vencer !== null && lote.dias_para_vencer <= 30
}

function adicionarLinha() {
  form.value.itens.push(novaLinha())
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
    const lote = lotePorId.value[Number(item.lote_id)]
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

async function carregar() {
  carregando.value = true
  try {
    const [respostaClientes, respostaLotes] = await Promise.all([
      clientesApi.listar({ por_pagina: 100 }),
      produtoAcabadoApi.lotesComSaldo(),
    ])
    clientes.value = respostaClientes.data
    lotesDisponiveis.value = respostaLotes.data

    if (editando.value) {
      const expedicao = await expedicoesApi.obter(props.id)
      const disponiveis = new Map(lotesDisponiveis.value.map((l) => [l.id, { ...l }]))

      for (const item of expedicao.itens) {
        const existente = disponiveis.get(item.lote_id)
        if (existente) {
          existente.saldo = String(Number(existente.saldo) + Number(item.quantidade))
        } else {
          disponiveis.set(item.lote_id, {
            id: item.lote_id,
            codigo_lote: item.lote.codigo_lote,
            produto: { nome: item.lote.produto },
            unidade_medida: item.lote.unidade_medida,
            data_fabricacao: item.lote.data_fabricacao,
            data_validade: item.lote.data_validade,
            dias_para_vencer: null,
            saldo: item.quantidade,
          })
        }
      }

      lotesDisponiveis.value = [...disponiveis.values()]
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
    }
  } catch (erro) {
    erroGeral.value = mensagemDeErro(erro, 'Não foi possível carregar os dados do formulário.')
  } finally {
    carregando.value = false
  }
}

onMounted(carregar)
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
    </header>

    <EstadoCarregando v-if="carregando" forma="pagina" rotulo="Carregando clientes e lotes disponíveis…" />

    <form v-else ref="formulario" class="pilha pilha--md" novalidate @submit.prevent="salvar">
      <ResumoErros v-if="erroGeral" :erros="erros" :mensagem="erroGeral" />

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Destino</h2>
          <div class="grade">
            <CampoSelecao
              v-model="form.cliente_id"
              class="grade__larga"
              rotulo="Cliente"
              obrigatorio
              placeholder="Escolha o cliente"
              :opcoes="opcoesCliente"
              :erro="erros.cliente_id"
              ajuda="Não está na lista? Cadastre em Cadastros, Clientes."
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

          <p v-if="!lotesExpediveis.length" class="alerta alerta--info">
            Nenhum lote com saldo disponível nesta data. Registre a produção antes de expedir.
          </p>
          <p v-if="lotesVencidos" class="texto-secundario">
            {{ lotesVencidos }} {{ lotesVencidos === 1 ? 'lote com saldo está vencido' : 'lotes com saldo estão vencidos' }}
            nesta data e não {{ lotesVencidos === 1 ? 'aparece' : 'aparecem' }} na lista.
            <RouterLink :to="{ name: 'estoque', query: { aba: 'produto' } }">Ver no estoque</RouterLink>
          </p>

          <p v-if="erros.itens" class="alerta alerta--erro" role="alert">{{ erros.itens }}</p>

          <ol class="linhas">
            <li v-for="(item, indice) in form.itens" :key="item.chave" class="linha">
              <CampoSelecao
                v-model="item.lote_id"
                class="linha__lote"
                :rotulo="`Lote ${indice + 1}`"
                placeholder="Escolha o lote"
                :opcoes="opcoesDoLote(indice)"
                :erro="erros[`itens.${indice}.lote_id`]"
                :ajuda="detalheDoLote(item)"
              />
              <CampoTexto
                v-model="item.quantidade"
                class="linha__quantidade"
                rotulo="Quantidade"
                tipo="number"
                passo="0.0001"
                minimo="0"
                :maximo="lotePorId[Number(item.lote_id)]?.saldo"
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
              <p v-if="venceLogo(item)" class="linha__aviso">
                Este lote vence em menos de 30 dias.
              </p>
            </li>
          </ol>

          <div>
            <button class="botao botao--secundario" type="button" @click="adicionarLinha">
              <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M8 3v10M3 8h10" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" /></svg>
              Adicionar lote
            </button>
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

.linha__aviso {
  grid-column: 1 / -1;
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
