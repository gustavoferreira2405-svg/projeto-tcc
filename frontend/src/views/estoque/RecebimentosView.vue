<script setup>
import { computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { recebimentosApi } from '@/api/estoque'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import MenuAcoes from '@/components/ui/MenuAcoes.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { formatarData, formatarMoeda, formatarPrazo, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'
import { useCadastrosStore } from '@/stores/cadastros'

const auth = useAuthStore()
const cadastros = useCadastrosStore()
const route = useRoute()
const router = useRouter()

const crud = useCrud({
  api: recebimentosApi,
  rotuloItem: 'recebimento',
  filtrosIniciais: { materia_prima_id: '', fornecedor_id: '' },
  formVazio: () => ({
    materia_prima_id: '',
    numero_lote: '',
    fornecedor_id: '',
    procedencia: '',
    documento_fiscal: '',
    quantidade_recebida: '',
    custo_unitario: '',
    data_recebimento: new Date().toISOString().slice(0, 10),
    data_validade: '',
    observacoes: '',
  }),
  aoMudar: () => cadastros.invalidar(),
})

const colunas = [
  { chave: 'numero_lote', rotulo: 'Lote' },
  { chave: 'materia_prima', rotulo: 'Matéria-prima' },
  { chave: 'fornecedor', rotulo: 'Fornecedor' },
  { chave: 'data_recebimento', rotulo: 'Recebido em' },
  { chave: 'quantidade_recebida', rotulo: 'Quantidade', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Saldo', alinhamento: 'direita' },
  { chave: 'data_validade', rotulo: 'Validade' },
]

const materiasPrimas = computed(() => [
  { valor: '', rotulo: 'Todas' },
  ...cadastros.materiasPrimasParaSelecao,
])

const fornecedores = computed(() => [
  { valor: '', rotulo: 'Todos' },
  ...cadastros.fornecedoresParaSelecao,
])

const filtrosExtras = computed(
  () => [crud.filtros.materia_prima_id, crud.filtros.fornecedor_id].filter(Boolean).length,
)

const temErroNoFormulario = computed(
  () => Boolean(crud.erroForm) || Object.keys(crud.erros).length > 0,
)

const unidadeDoFormulario = computed(
  () => cadastros.materiaPrimaPorId(crud.form.materia_prima_id)?.unidade_medida ?? '',
)

function diasParaVencer(recebimento) {
  if (!recebimento.data_validade) return null
  const hoje = new Date()
  hoje.setHours(0, 0, 0, 0)
  const validade = new Date(...recebimento.data_validade.split('-').map((p, i) => (i === 1 ? Number(p) - 1 : Number(p))))
  return Math.round((validade - hoje) / 86400000)
}

function abrirPedidoDeRegistro() {
  if (route.query.novo !== '1') return
  crud.abrirCriacao()
  router.replace({ query: { ...route.query, novo: undefined } })
}

async function abrirPedidoDeCorrecao() {
  const id = route.query.editar
  if (!id) return
  router.replace({ query: { ...route.query, editar: undefined } })
  try {
    const recebimento = await recebimentosApi.obter(id)
    if (recebimento.acoes?.corrigir) crud.abrirEdicao(recebimento)
  } catch {
    return
  }
}

watch(() => route.query.novo, abrirPedidoDeRegistro)
watch(() => route.query.editar, abrirPedidoDeCorrecao)

onMounted(() => {
  cadastros.carregar()
  crud.carregar()
  abrirPedidoDeRegistro()
  abrirPedidoDeCorrecao()
})
</script>
<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Recebimentos de matéria-prima</h1>
        <p class="texto-secundario">Registre cada entrega de matéria-prima que chega à agroindústria.</p>
        <ComoFunciona>
          <p>
            O recebimento é o primeiro dos três registros do sistema, antes do lote de produção e da
            expedição. A compra acontece antes e fora da produção, por isso é registrada à parte.
          </p>
          <p>
            O estoque de matéria-prima parte daqui: cada entrega soma ao saldo, e cada lote de
            produção que a usa desconta dele.
          </p>
        </ComoFunciona>
      </div>
      <div class="cabecalho__acoes">
        <RouterLink class="botao botao--secundario" :to="{ name: 'recebimentos.importar' }">
          Importar nota fiscal (XML)
        </RouterLink>
        <button class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
          Registrar recebimento
        </button>
      </div>
    </header>
    <BarraFiltros :ativos="filtrosExtras" :pode-limpar="crud.temFiltro" @limpar="crud.limparFiltros()">
      <template #principal>
        <CampoTexto
          v-model="crud.filtros.busca"
          rotulo="Buscar lote, procedência ou nota"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
      <CampoSelecao
        v-model="crud.filtros.materia_prima_id"
        rotulo="Matéria-prima"
        :opcoes="materiasPrimas"
      />
      <CampoSelecao
        v-model="crud.filtros.fornecedor_id"
        rotulo="Fornecedor"
        :opcoes="fornecedores"
      />
    </BarraFiltros>
    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(crud.paginacao.total, 'entrega', 'entregas') }}</h2>
        <span class="secao-cab__meta">da mais recente para a mais antiga</span>
      </div>
      <TabelaCadastro
        :colunas="colunas"
        :linhas="crud.itens"
        :carregando="crud.carregando"
        :erro="crud.erroLista"
        :recarregar="crud.carregar"
        tem-acoes
        :mensagem-vazia="
          crud.temFiltro
            ? 'Nenhum recebimento para os filtros aplicados.'
            : 'Nenhum recebimento registrado ainda.'
        "
      >
        <template #vazio>
          <button v-if="crud.temFiltro" class="botao botao--secundario" type="button" @click="crud.limparFiltros()">
            Limpar filtros
          </button>
          <template v-else>
            <button class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
              Registrar o primeiro recebimento
            </button>
            <RouterLink class="botao botao--secundario" :to="{ name: 'recebimentos.importar' }">
              Importar nota fiscal (XML)
            </RouterLink>
          </template>
        </template>
        <template #celula-numero_lote="{ linha }">
          <EtiquetaLote :codigo="linha.numero_lote" origem />
        </template>
        <template #celula-materia_prima="{ linha }">
          {{ linha.materia_prima?.nome ?? '—' }}
        </template>
        <template #celula-fornecedor="{ linha }">
          {{ linha.fornecedor?.nome ?? '—' }}
        </template>
        <template #celula-data_recebimento="{ linha }">
          <span class="numero">{{ formatarData(linha.data_recebimento) }}</span>
        </template>
        <template #celula-quantidade_recebida="{ linha }">
          <span class="numero">
            {{ formatarQuantidade(linha.quantidade_recebida, linha.materia_prima?.unidade_medida) }}
          </span>
        </template>
        <template #celula-saldo="{ linha }">
          <span>
            <strong class="numero" :class="{ 'numero--zerado': Number(linha.saldo) === 0 }">
              {{ formatarQuantidade(linha.saldo, linha.materia_prima?.unidade_medida) }}
            </strong>
            <span v-if="linha.quantidade_recebida === null" class="campo__ajuda"> desconhecido </span>
          </span>
        </template>
        <template #celula-data_validade="{ linha }">
          <span class="validade">
            <span class="numero">{{ formatarData(linha.data_validade) }}</span>
            <span
              v-if="diasParaVencer(linha) !== null && diasParaVencer(linha) <= 30 && Number(linha.saldo) > 0"
              class="etiqueta"
              :class="diasParaVencer(linha) < 0 ? 'etiqueta--erro' : 'etiqueta--alerta'"
            >
              {{ formatarPrazo(diasParaVencer(linha), true) }}
            </span>
          </span>
        </template>
        <template #acoes="{ linha }">
          <button v-if="linha.acoes?.corrigir" class="botao-link" type="button" @click="crud.abrirEdicao(linha)">Editar</button>
          <MenuAcoes v-if="linha.acoes?.excluir" :rotulo="`a entrega ${linha.numero_lote}`">
            <button
              v-if="!linha.total_lotes_atendidos"
              class="menu-acoes__item menu-acoes__item--perigo"
              type="button"
              @click="crud.pedirExclusao(linha)"
            >
              Excluir entrega
            </button>
            <p v-else class="menu-acoes__nota">
              Não pode ser excluída: já foi usada na produção e é a origem registrada desses
              lotes. Para corrigir um dado, use Editar.
            </p>
          </MenuAcoes>
        </template>
      </TabelaCadastro>
      <PaginacaoSimples
        v-model="crud.filtros.pagina"
        :ultima-pagina="crud.paginacao.ultimaPagina"
        :total="crud.paginacao.total"
      />
    </div>
    <ModalDialogo
      :aberto="crud.modalAberto"
      :titulo="crud.tituloForm"
      largura-maxima="620px"
      @fechar="crud.fecharModal()"
    >
      <form id="form-recebimento" class="pilha pilha--sm" novalidate @submit.prevent="crud.salvar()">
        <ResumoErros
          v-if="temErroNoFormulario"
          :erros="crud.erros"
          :mensagem="crud.erroForm || 'Revise os campos destacados.'"
          seletor="#form-recebimento"
        />
        <div class="grade">
          <CampoSelecao
            v-model="crud.form.materia_prima_id"
            rotulo="Matéria-prima"
            obrigatorio
            placeholder="Selecione"
            :opcoes="cadastros.materiasPrimasParaSelecao"
            :erro="crud.erros.materia_prima_id"
          />
          <CampoTexto
            v-model="crud.form.numero_lote"
            rotulo="Número do lote"
            :limite-caracteres="LIMITES.NUMERO_LOTE"
            obrigatorio
            :erro="crud.erros.numero_lote"
            ajuda="O que veio na nota ou na embalagem do fornecedor"
          />
        </div>
        <div class="grade">
          <CampoSelecao
            v-model="crud.form.fornecedor_id"
            rotulo="Fornecedor"
            placeholder="Não informado"
            :opcoes="cadastros.fornecedoresParaSelecao"
            :erro="crud.erros.fornecedor_id"
          />
          <CampoTexto
            v-model="crud.form.procedencia"
            rotulo="Procedência"
            :limite-caracteres="LIMITES.PROCEDENCIA"
            obrigatorio
            :erro="crud.erros.procedencia"
            ajuda="Fazenda ou região de origem"
          />
          <CampoTexto
            v-model="crud.form.documento_fiscal"
            rotulo="Nota fiscal"
            :limite-caracteres="LIMITES.DOCUMENTO_FISCAL"
            :erro="crud.erros.documento_fiscal"
            ajuda="Opcional, por exemplo NF-e 4871. Ajuda a localizar a compra num recall."
          />
        </div>
        <div class="grade">
          <CampoTexto
            v-model="crud.form.quantidade_recebida"
            :rotulo="`Quantidade recebida${unidadeDoFormulario ? ` (${unidadeDoFormulario})` : ''}`"
            tipo="number"
            passo="0.0001"
            inputmode="decimal"
            :minimo="LIMITES.QUANTIDADE_MINIMA"
            :maximo="LIMITES.QUANTIDADE_MAXIMA"
            :erro="crud.erros.quantidade_recebida"
            ajuda="Opcional. Sem ela o saldo desta entrega fica indisponível."
          />
          <CampoTexto
            v-if="auth.pode('custos.ver') || !crud.editando"
            v-model="crud.form.custo_unitario"
            rotulo="Preço pago por unidade (R$)"
            tipo="number"
            passo="0.0001"
            inputmode="decimal"
            minimo="0"
            :maximo="LIMITES.VALOR_MAXIMO"
            obrigatorio
            :erro="crud.erros.custo_unitario"
            ajuda="É este preço que entra no custo dos lotes que usarem esta entrega."
          />
        </div>
        <div class="grade">
          <CampoTexto
            v-model="crud.form.data_recebimento"
            rotulo="Data do recebimento"
            tipo="date"
            :minimo="LIMITES.DATA_MINIMA"
            :maximo="LIMITES.HOJE"
            :erro="crud.erros.data_recebimento"
          />
          <CampoTexto
            v-model="crud.form.data_validade"
            rotulo="Validade"
            tipo="date"
            :minimo="crud.form.data_recebimento || LIMITES.DATA_MINIMA"
            :maximo="LIMITES.DATA_MAXIMA"
            :erro="crud.erros.data_validade"
            ajuda="Opcional. Habilita o alerta de vencimento."
          />
        </div>
        <CampoTexto
          v-model="crud.form.observacoes"
          rotulo="Observações"
          multilinha
          :limite-caracteres="LIMITES.TEXTO_LONGO"
          :erro="crud.erros.observacoes"
        />
      </form>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.fecharModal()">
          Cancelar
        </button>
        <button
          class="botao botao--primario"
          type="submit"
          form="form-recebimento"
          :disabled="crud.salvando"
        >
          {{ crud.salvando ? 'Salvando…' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>
    <ModalDialogo
      :aberto="Boolean(crud.itemParaExcluir)"
      titulo="Excluir recebimento"
      largura-maxima="460px"
      @fechar="crud.cancelarExclusao()"
    >
      <div class="pilha pilha--sm">
        <p v-if="crud.erroExclusao" class="alerta alerta--erro" role="alert">
          {{ crud.erroExclusao }}
        </p>
        <p>
          Excluir a entrega <strong class="numero">{{ crud.itemParaExcluir?.numero_lote }}</strong
          >?
        </p>
        <p class="alerta alerta--info">
          Só é possível excluir entregas que ainda não foram usadas na produção. Uma entrega já
          consumida é a origem registrada daquela matéria-prima, e apagá-la romperia a
          rastreabilidade.
        </p>
      </div>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="crud.cancelarExclusao()">
          Cancelar
        </button>
        <button
          class="botao botao--perigo"
          type="button"
          :disabled="crud.excluindo"
          @click="crud.confirmarExclusao()"
        >
          {{ crud.excluindo ? 'Excluindo…' : 'Excluir' }}
        </button>
      </template>
    </ModalDialogo>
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

.cabecalho .pilha {
  max-width: 68ch;
}

.cabecalho__acoes {
  display: flex;
  flex-wrap: wrap;
  gap: 0.6rem;
}

.cabecalho__acoes .botao {
  text-decoration: none;
}

.grade {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.validade {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: var(--espaco-2);
}

.validade .etiqueta {
  margin-left: 0;
}

.numero--zerado {
  color: var(--cinza-500);
}

@media (max-width: 720px) {
  .cabecalho__acoes,
  .cabecalho .botao {
    width: 100%;
  }
}
</style>
