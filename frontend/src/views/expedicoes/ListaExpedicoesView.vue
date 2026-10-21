<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { clientesApi } from '@/api/cadastros'
import { expedicoesApi } from '@/api/expedicoes'
import { mensagemDeErro } from '@/api/http'
import AcoesDaLinha from '@/components/ui/AcoesDaLinha.vue'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import ConfirmarExclusao from '@/components/ui/ConfirmarExclusao.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { useExclusao } from '@/composables/useExclusao'
import { descreverPeriodo, formatarData, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const expedicoes = ref([])
const clientes = ref([])
const paginacao = ref({ ultimaPagina: 1, total: 0 })
const carregando = ref(false)
const erro = ref('')

const filtros = reactive({
  busca: '',
  cliente_id: '',
  codigo_lote: '',
  data_inicio: '',
  data_fim: '',
  pagina: 1,
})

const opcoesCliente = computed(() => clientes.value.map((c) => ({ valor: c.id, rotulo: c.nome })))

const colunas = [
  { chave: 'data_expedicao', rotulo: 'Data' },
  { chave: 'cliente', rotulo: 'Cliente' },
  { chave: 'documento_fiscal', rotulo: 'Nota fiscal' },
  { chave: 'itens', rotulo: 'Lotes' },
]

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resposta = await expedicoesApi.listar({
      busca: filtros.busca || undefined,
      cliente_id: filtros.cliente_id || undefined,
      codigo_lote: filtros.codigo_lote || undefined,
      data_inicio: filtros.data_inicio || undefined,
      data_fim: filtros.data_fim || undefined,
      page: filtros.pagina,
    })
    expedicoes.value = resposta.data
    paginacao.value = { ultimaPagina: resposta.meta.last_page, total: resposta.meta.total }
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar as expedições.')
    expedicoes.value = []
  } finally {
    carregando.value = false
  }
}

let espera
watch(
  () => [filtros.busca, filtros.cliente_id, filtros.codigo_lote, filtros.data_inicio, filtros.data_fim],
  () => {
    clearTimeout(espera)
    espera = setTimeout(() => {
      filtros.pagina = 1
      carregar()
    }, 350)
  },
)

watch(() => filtros.pagina, carregar)

const temFiltro = computed(() =>
  Boolean(filtros.busca || filtros.cliente_id || filtros.codigo_lote || filtros.data_inicio || filtros.data_fim),
)

const filtrosExtras = computed(
  () => [filtros.cliente_id, filtros.data_inicio, filtros.data_fim].filter(Boolean).length,
)

const periodo = computed(() =>
  filtros.data_inicio || filtros.data_fim
    ? `saídas ${descreverPeriodo(filtros.data_inicio, filtros.data_fim)}`
    : 'todo o histórico',
)

function limparFiltros() {
  Object.assign(filtros, { busca: '', cliente_id: '', codigo_lote: '', data_inicio: '', data_fim: '', pagina: 1 })
}

const nomeDaExpedicao = (expedicao) => expedicao.documento_fiscal || `Expedição ${expedicao.id}`

const exclusao = reactive(
  useExclusao({
    excluir: (expedicao) => expedicoesApi.excluir(expedicao.id),
    mensagemDeSucesso: () => 'Expedição excluída. As quantidades voltaram ao saldo dos lotes.',
    aoExcluir: carregar,
  }),
)

onMounted(async () => {
  carregar()
  try {
    clientes.value = (await clientesApi.listar({ por_pagina: 100 })).data
  } catch {
    clientes.value = []
  }
})
</script>

<template>
  <section class="pilha pilha--md">
    <header class="cabecalho">
      <div class="pilha">
        <h1>Expedições</h1>
        <p class="texto-secundario">Registre cada saída de produto acabado para um cliente.</p>
        <ComoFunciona>
          <p>
            A expedição é o terceiro registro do sistema. É ela que diz para onde foi cada lote e,
            num recall, a quem avisar.
          </p>
          <p>Cada expedição desconta do saldo de produto acabado do lote que saiu.</p>
        </ComoFunciona>
      </div>
      <RouterLink v-if="auth.pode('saidas.registrar')" class="botao botao--primario" :to="{ name: 'expedicoes.nova' }">
        Registrar expedição
      </RouterLink>
    </header>

    <BarraFiltros :ativos="filtrosExtras" :pode-limpar="temFiltro" @limpar="limparFiltros">
      <template #principal>
        <CampoTexto
          v-model="filtros.codigo_lote"
          rotulo="Código do lote"
          tipo="search"
          :limite-caracteres="LIMITES.BUSCA"
        />
      </template>
      <CampoSelecao v-model="filtros.cliente_id" rotulo="Cliente" placeholder="Todos" :opcoes="opcoesCliente" />
      <CampoTexto
        v-model="filtros.data_inicio"
        rotulo="Saídas de"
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
    </BarraFiltros>

    <div class="pilha pilha--sm">
      <div class="secao-cab">
        <h2>{{ plural(paginacao.total, 'expedição', 'expedições') }}</h2>
        <span class="secao-cab__meta">{{ periodo }}</span>
      </div>

      <TabelaCadastro
        :colunas="colunas"
        :linhas="expedicoes"
        :carregando="carregando"
        :erro="erro"
        :recarregar="carregar"
        tem-acoes
        :mensagem-vazia="temFiltro ? 'Nenhuma expedição para os filtros aplicados.' : 'Nenhuma expedição registrada ainda.'"
      >
        <template #vazio>
          <button v-if="temFiltro" class="botao botao--secundario" type="button" @click="limparFiltros">
            Limpar filtros
          </button>
          <RouterLink v-else-if="auth.pode('saidas.registrar')" class="botao botao--primario" :to="{ name: 'expedicoes.nova' }">
            Registrar a primeira expedição
          </RouterLink>
        </template>
        <template #acoes="{ linha }">
          <AcoesDaLinha
            :rotulo="`expedição ${nomeDaExpedicao(linha)}`"
            :acoes="linha.acoes"
            :ver="{ name: 'expedicoes.detalhe', params: { id: linha.id } }"
            :editar="{ name: 'expedicoes.editar', params: { id: linha.id } }"
            @excluir="exclusao.pedir(linha)"
          />
        </template>
        <template #celula-data_expedicao="{ linha }">
          <span class="numero">{{ formatarData(linha.data_expedicao) }}</span>
        </template>
        <template #celula-cliente="{ linha }">
          <span class="cliente">
            {{ linha.cliente?.nome }}
            <span v-if="linha.cliente?.localidade" class="texto-secundario">{{ linha.cliente.localidade }}</span>
          </span>
        </template>
        <template #celula-documento_fiscal="{ linha }">
          <RouterLink class="numero" :to="{ name: 'expedicoes.detalhe', params: { id: linha.id } }">
            {{ linha.documento_fiscal || `Expedição ${linha.id}` }}
          </RouterLink>
        </template>
        <template #celula-itens="{ linha }">
          <ul class="itens">
            <li v-for="item in linha.itens" :key="item.id">
              <EtiquetaLote v-if="item.lote?.codigo_lote" :codigo="item.lote.codigo_lote" :lote-id="item.lote_id ?? item.lote?.id" />
              <span class="texto-secundario numero">
                {{ formatarQuantidade(item.quantidade, item.lote?.unidade_medida) }}
              </span>
            </li>
          </ul>
        </template>
      </TabelaCadastro>

      <PaginacaoSimples
        v-model="filtros.pagina"
        :ultima-pagina="paginacao.ultimaPagina"
        :total="paginacao.total"
      />
    </div>

    <ConfirmarExclusao
      :aberto="Boolean(exclusao.alvo)"
      titulo="Excluir expedição"
      pergunta="Excluir a expedição"
      :registro="exclusao.alvo ? nomeDaExpedicao(exclusao.alvo) : ''"
      consequencia="As quantidades voltam ao saldo dos lotes, e o cliente deixa de aparecer como destino deles. O registro fica guardado na auditoria."
      :erro="exclusao.erro"
      :excluindo="exclusao.excluindo"
      @confirmar="exclusao.confirmar()"
      @cancelar="exclusao.cancelar()"
    />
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
  max-width: 60ch;
}

.cliente {
  display: flex;
  flex-direction: column;
}

.cliente .texto-secundario {
  font-size: var(--tipo-meta);
}

.itens {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.itens li {
  display: flex;
  align-items: baseline;
  gap: 0.5rem;
  flex-wrap: wrap;
}

.cabecalho .botao {
  text-decoration: none;
}

@media (max-width: 620px) {
  .cabecalho .botao {
    width: 100%;
  }
}
</style>
