<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { clientesApi } from '@/api/cadastros'
import { expedicoesApi } from '@/api/expedicoes'
import { mensagemDeErro } from '@/api/http'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import TabelaCadastro from '@/components/ui/TabelaCadastro.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'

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

function limparFiltros() {
  Object.assign(filtros, { busca: '', cliente_id: '', codigo_lote: '', data_inicio: '', data_fim: '', pagina: 1 })
}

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
      <RouterLink class="botao botao--primario" :to="{ name: 'expedicoes.nova' }">
        Registrar expedição
      </RouterLink>
    </header>

    <div class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <div class="filtros">
          <CampoSelecao v-model="filtros.cliente_id" rotulo="Cliente" placeholder="Todos" :opcoes="opcoesCliente" />
          <CampoTexto
            v-model="filtros.codigo_lote"
            rotulo="Código do lote"
            tipo="search"
            :limite-caracteres="LIMITES.BUSCA"
          />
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
          <button
            v-if="temFiltro"
            class="botao botao--secundario filtros__limpar"
            type="button"
            @click="limparFiltros"
          >
            Limpar
          </button>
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
            <RouterLink v-else class="botao botao--primario" :to="{ name: 'expedicoes.nova' }">
              Registrar a primeira expedição
            </RouterLink>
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
            <span class="numero">{{ linha.documento_fiscal || '—' }}</span>
          </template>
          <template #celula-itens="{ linha }">
            <ul class="itens">
              <li v-for="item in linha.itens" :key="item.id">
                <EtiquetaLote v-if="item.lote?.codigo_lote" :codigo="item.lote.codigo_lote" />
                <span class="texto-secundario">
                  {{ formatarQuantidade(item.quantidade, item.lote?.unidade_medida) }}
                </span>
              </li>
            </ul>
          </template>
          <template #acoes="{ linha }">
            <RouterLink class="botao-link" :to="{ name: 'expedicoes.detalhe', params: { id: linha.id } }">
              Ver detalhe
            </RouterLink>
          </template>
        </TabelaCadastro>

        <PaginacaoSimples
          v-model="filtros.pagina"
          :ultima-pagina="paginacao.ultimaPagina"
          :total="paginacao.total"
        />
      </div>
    </div>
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

.filtros {
  display: grid;
  grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr) minmax(0, 0.8fr) minmax(0, 0.8fr) auto;
  align-items: end;
  gap: 1rem;
  padding-bottom: 0.5rem;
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
  gap: 0.5rem;
  flex-wrap: wrap;
}

@media (max-width: 960px) {
  .filtros {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filtros__limpar {
    grid-column: 1 / -1;
  }
}

@media (max-width: 560px) {
  .filtros {
    grid-template-columns: 1fr;
  }

  .cabecalho .botao {
    width: 100%;
  }
}
</style>
