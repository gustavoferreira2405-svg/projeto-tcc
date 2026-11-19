<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { buscarFornecedores, buscarMateriasPrimas, opcaoDeFornecedor, opcaoDeMateriaPrima } from '@/api/busca'
import { recebimentosApi } from '@/api/estoque'
import ImprimirEtiquetas from '@/components/etiquetas/ImprimirEtiquetas.vue'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoBusca from '@/components/ui/CampoBusca.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import AcoesDaLinha from '@/components/ui/AcoesDaLinha.vue'
import CabecalhoPagina from '@/components/ui/CabecalhoPagina.vue'
import ConferenciaDeValores from '@/components/ui/ConferenciaDeValores.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import ResumoErros from '@/components/ui/ResumoErros.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useCrud } from '@/composables/useCrud'
import { useEscolhidas } from '@/composables/useEscolhidas'
import { formatarData, formatarMoeda, formatarPrazo, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { diasAte, hoje, LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const recemSalvo = ref(null)
const paraImprimir = ref([])

const crud = useCrud({
  api: recebimentosApi,
  rotuloItem: 'recebimento',
  descreverItem: (recebimento) => recebimento.codigo,
  aoCriar: (recebimento) => {
    recemSalvo.value = recebimento
  },
  filtrosIniciais: { materia_prima_id: '', fornecedor_id: '' },
  formVazio: () => ({
    materia_prima_id: '',
    numero_lote: '',
    fornecedor_id: '',
    procedencia: '',
    documento_fiscal: '',
    quantidade_recebida: '',
    custo_unitario: '',
    data_recebimento: hoje(),
    data_validade: '',
    observacoes: '',
  }),
})

const colunas = [
  { chave: 'codigo', rotulo: 'Código' },
  { chave: 'numero_lote', rotulo: 'Lote do fornecedor' },
  { chave: 'materia_prima', rotulo: 'Matéria-prima' },
  { chave: 'fornecedor', rotulo: 'Fornecedor' },
  { chave: 'data_recebimento', rotulo: 'Recebido em' },
  { chave: 'quantidade_recebida', rotulo: 'Quantidade', alinhamento: 'direita' },
  { chave: 'saldo', rotulo: 'Saldo', alinhamento: 'direita' },
  { chave: 'data_validade', rotulo: 'Validade' },
]

const materiasPrimasDoFiltro = buscarMateriasPrimas()
const fornecedoresDoFiltro = buscarFornecedores()
const buscarMateriasPrimasAtivas = buscarMateriasPrimas(() => ({ ativos: true }))
const materiasPrimas = useEscolhidas(buscarMateriasPrimasAtivas, opcaoDeMateriaPrima)
const fornecedores = useEscolhidas(fornecedoresDoFiltro, opcaoDeFornecedor)

watch(
  () => crud.editando,
  (registro) => {
    materiasPrimas.guardarRegistro(registro?.materia_prima)
    fornecedores.guardarRegistro(registro?.fornecedor)
  },
)

const filtrosExtras = computed(
  () => [crud.filtros.materia_prima_id, crud.filtros.fornecedor_id].filter(Boolean).length,
)

const temErroNoFormulario = computed(
  () => Boolean(crud.erroForm) || Object.keys(crud.erros).length > 0,
)

const unidadeDoFormulario = computed(
  () => materiasPrimas.registro(crud.form.materia_prima_id)?.unidade_medida ?? '',
)

const mostraPreco = computed(() => auth.pode('custos.ver') || !crud.editando)

const rotuloDoPreco = computed(() =>
  unidadeDoFormulario.value ? `Preço pago por ${unidadeDoFormulario.value} (R$)` : 'Preço pago por unidade (R$)',
)

function numeroDigitado(valor) {
  if (valor === '' || valor === null || valor === undefined) return null
  const numero = Number(valor)
  return Number.isFinite(numero) ? numero : null
}

const totalDaEntrada = computed(() => {
  const quantidade = numeroDigitado(crud.form.quantidade_recebida)
  const preco = numeroDigitado(crud.form.custo_unitario)
  return mostraPreco.value && quantidade !== null && preco !== null ? quantidade * preco : null
})

function diasParaVencer(recebimento) {
  return diasAte(recebimento.data_validade)
}

function imprimir(recebimentos) {
  paraImprimir.value = recebimentos.map((recebimento) => ({
    id: recebimento.id,
    codigo: recebimento.codigo,
    nome: recebimento.materia_prima?.nome ?? '',
  }))
}

function imprimirRecemSalvo() {
  const recebimento = recemSalvo.value
  recemSalvo.value = null
  imprimir([recebimento])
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
    if (recebimento.acoes?.editar) crud.abrirEdicao(recebimento)
  } catch {
    return
  }
}

watch(() => route.query.novo, abrirPedidoDeRegistro)
watch(() => route.query.editar, abrirPedidoDeCorrecao)

onMounted(() => {
  crud.carregar()
  abrirPedidoDeRegistro()
  abrirPedidoDeCorrecao()
})
</script>
<template>
  <section class="pilha pilha--md">
    <CabecalhoPagina
      titulo="Recebimentos de matéria-prima"
      topico="registrar-recebimento"
      descricao="Registre a matéria-prima que chega à agroindústria, um recebimento por lote do fornecedor."
    >
      <template #ajuda>
        <p>
          O recebimento é o primeiro dos três registros do sistema, antes do lote de produção e da
          expedição. A compra acontece antes e fora da produção, por isso é registrada à parte.
        </p>
        <p>
          O estoque de matéria-prima parte daqui: cada recebimento soma ao saldo, e cada lote de
          produção que o usa desconta dele.
        </p>
        <p>
          Ao salvar, o recebimento ganha um código que nunca muda, como ENT-20260912-003. Imprima a
          etiqueta com esse código e o QR Code e cole no palete, na pilha ou na caixa. No registro do
          lote, ler a etiqueta escolhe o recebimento certo.
        </p>
      </template>
      <template v-if="auth.pode('entradas.registrar')" #acoes>
        <RouterLink class="botao botao--secundario" :to="{ name: 'recebimentos.importar' }">
          Importar nota fiscal (XML)
        </RouterLink>
        <button class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
          Registrar recebimento
        </button>
      </template>
    </CabecalhoPagina>
    <BarraFiltros :ativos="filtrosExtras" :pode-limpar="crud.temFiltro" @limpar="crud.limparFiltros()">
      <template #principal>
        <CampoTexto
          v-model="crud.filtros.busca"
          rotulo="Buscar código, lote, procedência ou nota"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
      <CampoBusca
        v-model="crud.filtros.materia_prima_id"
        rotulo="Matéria-prima"
        opcao-todos="Todas"
        :buscar="materiasPrimasDoFiltro"
      />
      <CampoBusca
        v-model="crud.filtros.fornecedor_id"
        rotulo="Fornecedor"
        opcao-todos="Todos"
        :buscar="fornecedoresDoFiltro"
      />
    </BarraFiltros>
    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(crud.paginacao.total, 'recebimento', 'recebimentos') }}</h2>
        <span class="secao-cab__meta">da mais recente para a mais antiga</span>
      </div>
      <TabelaCadastro
        cabecalho-fixo
        destaque="materia_prima"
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
          <template v-else-if="auth.pode('entradas.registrar')">
            <button class="botao botao--primario" type="button" @click="crud.abrirCriacao()">
              Registrar o primeiro recebimento
            </button>
            <RouterLink class="botao botao--secundario" :to="{ name: 'recebimentos.importar' }">
              Importar nota fiscal (XML)
            </RouterLink>
          </template>
        </template>
        <template #celula-codigo="{ linha }">
          <strong class="numero">{{ linha.codigo }}</strong>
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
          <AcoesDaLinha
            :rotulo="`recebimento ${linha.codigo}`"
            :acoes="linha.acoes"
            :rotulo-etiqueta="`Imprimir etiqueta do recebimento ${linha.codigo}`"
            @editar="crud.abrirEdicao(linha)"
            @etiqueta="imprimir([linha])"
            @excluir="crud.pedirExclusao(linha)"
          />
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
          <CampoBusca
            v-model="crud.form.materia_prima_id"
            rotulo="Matéria-prima"
            obrigatorio
            placeholder="Digite o nome"
            :buscar="buscarMateriasPrimasAtivas"
            :opcao-atual="materiasPrimas.opcao(crud.form.materia_prima_id)"
            :erro="crud.erros.materia_prima_id"
            @escolher="materiasPrimas.guardar"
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
          <CampoBusca
            v-model="crud.form.fornecedor_id"
            rotulo="Fornecedor"
            placeholder="Não informado"
            :buscar="fornecedoresDoFiltro"
            :opcao-atual="fornecedores.opcao(crud.form.fornecedor_id)"
            :erro="crud.erros.fornecedor_id"
            ajuda="Opcional. O × deixa sem fornecedor."
            @escolher="fornecedores.guardar"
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
            data-campo="quantidade_recebida"
            :rotulo="`Quantidade recebida${unidadeDoFormulario ? ` (${unidadeDoFormulario})` : ''}`"
            tipo="number"
            passo="0.0001"
            inputmode="decimal"
            :minimo="LIMITES.QUANTIDADE_MINIMA"
            :maximo="LIMITES.QUANTIDADE_MAXIMA"
            :erro="crud.erros.quantidade_recebida"
            ajuda="Opcional. Sem ela o saldo deste recebimento fica indisponível."
          />
          <CampoTexto
            v-if="mostraPreco"
            v-model="crud.form.custo_unitario"
            data-campo="custo_unitario"
            :rotulo="rotuloDoPreco"
            tipo="number"
            passo="0.0001"
            inputmode="decimal"
            minimo="0"
            :maximo="LIMITES.VALOR_MAXIMO"
            obrigatorio
            :erro="crud.erros.custo_unitario"
            ajuda="É este preço que entra no custo dos lotes que usarem este recebimento."
          />
        </div>
        <p v-if="totalDaEntrada !== null" class="total-da-entrada">
          Total desta entrada: <strong class="numero">{{ formatarMoeda(totalDaEntrada) }}</strong>
        </p>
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
            data-campo="data_validade"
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
        <ConferenciaDeValores
          v-if="crud.conferencia.pendente"
          :avisos="crud.conferencia.avisos"
          seletor="#form-recebimento"
          acao="Está certo, salvar"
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
          {{ crud.salvando ? 'Salvando…' : crud.conferencia.pendente ? 'Está certo, salvar' : 'Salvar' }}
        </button>
      </template>
    </ModalDialogo>
    <ModalDialogo
      :aberto="Boolean(recemSalvo)"
      titulo="Recebimento salvo"
      largura-maxima="460px"
      @fechar="recemSalvo = null"
    >
      <div class="pilha pilha--sm" role="status">
        <p>
          Recebimento <strong class="numero">{{ recemSalvo?.codigo }}</strong> salvo.
        </p>
        <p v-if="recemSalvo?.acoes?.etiqueta" class="texto-secundario">
          Imprima a etiqueta para colar no palete, na pilha ou na caixa da matéria-prima.
        </p>
      </div>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="recemSalvo = null">Fechar</button>
        <button
          v-if="recemSalvo?.acoes?.etiqueta"
          class="botao botao--primario"
          type="button"
          @click="imprimirRecemSalvo"
        >
          Imprimir etiqueta
        </button>
      </template>
    </ModalDialogo>
    <ImprimirEtiquetas
      :aberto="paraImprimir.length > 0"
      tipo="recebimentos"
      :registros="paraImprimir"
      @fechar="paraImprimir = []"
    />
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
          Excluir o recebimento <strong class="numero">{{ crud.itemParaExcluir?.codigo }}</strong>, do lote do
          fornecedor <strong class="numero">{{ crud.itemParaExcluir?.numero_lote }}</strong>?
        </p>
        <p class="alerta alerta--info">
          Só é possível excluir recebimentos que ainda não foram usados na produção. Um recebimento
          já consumido é a origem registrada daquela matéria-prima, e apagá-lo romperia a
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

.total-da-entrada {
  margin: 0;
  font-size: var(--tipo-rotulo);
  color: var(--cinza-700);
}

.total-da-entrada strong {
  color: var(--cinza-900);
}
</style>
