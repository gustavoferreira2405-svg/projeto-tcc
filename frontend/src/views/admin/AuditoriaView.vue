<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'

import { auditoriaApi } from '@/api/administracao'
import { mensagemDeErro } from '@/api/http'
import {
  ACOES_COM_VALORES,
  ACOES_DE_ACESSO,
  ROTULOS_DE_SITUACAO,
  comoEstavaAoSerExcluido,
  rotuloDaAcao,
  rotuloDaEntidade,
} from '@/auditoria'
import BarraFiltros from '@/components/ui/BarraFiltros.vue'
import CabecalhoPagina from '@/components/ui/CabecalhoPagina.vue'
import CampoSelecao from '@/components/ui/CampoSelecao.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import PaginacaoSimples from '@/components/ui/PaginacaoSimples.vue'
import { LIMITES } from '@/limites'

const registros = ref([])
const opcoes = ref({ acoes: [], entidades: [] })
const paginacao = ref({ ultimaPagina: 1, total: 0 })
const carregando = ref(false)
const erro = ref('')

const filtros = reactive({
  acao: '',
  entidade: '',
  data_inicio: '',
  data_fim: '',
  pagina: 1,
})

const opcoesAcao = computed(() => [
  { valor: '', rotulo: 'Todas' },
  ...opcoes.value.acoes.map((a) => ({ valor: a, rotulo: rotuloDaAcao(a) })),
])

const opcoesEntidade = computed(() => [
  { valor: '', rotulo: 'Todas' },
  ...opcoes.value.entidades.map((e) => ({ valor: e, rotulo: rotuloDaEntidade(e) })),
])

const dataHora = new Intl.DateTimeFormat('pt-BR', {
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

function formatarMomento(iso) {
  if (!iso) return '—'
  const data = new Date(iso)
  return Number.isNaN(data.getTime()) ? '—' : dataHora.format(data)
}

function formatarValor(valor) {
  if (valor === null || valor === undefined || valor === '') return '(vazio)'
  if (typeof valor === 'boolean') return valor ? 'sim' : 'não'
  if (typeof valor === 'object') return JSON.stringify(valor)
  return String(valor)
}

async function carregar() {
  carregando.value = true
  erro.value = ''

  try {
    const resposta = await auditoriaApi.listar({
      acao: filtros.acao || undefined,
      entidade: filtros.entidade || undefined,
      data_inicio: filtros.data_inicio || undefined,
      data_fim: filtros.data_fim || undefined,
      page: filtros.pagina,
    })

    registros.value = resposta.data
    opcoes.value = resposta.opcoes
    paginacao.value = {
      ultimaPagina: resposta.meta.last_page,
      total: resposta.meta.total,
    }
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar o registro de auditoria.')
    registros.value = []
  } finally {
    carregando.value = false
  }
}

let debounce
watch(
  () => [filtros.acao, filtros.entidade, filtros.data_inicio, filtros.data_fim],
  () => {
    clearTimeout(debounce)
    debounce = setTimeout(() => {
      filtros.pagina = 1
      carregar()
    }, 350)
  },
)

watch(() => filtros.pagina, carregar)

const filtrosAtivos = computed(
  () => [filtros.acao, filtros.entidade, filtros.data_inicio, filtros.data_fim].filter(Boolean).length,
)

function limparFiltros() {
  Object.assign(filtros, { acao: '', entidade: '', data_inicio: '', data_fim: '', pagina: 1 })
}

onMounted(carregar)
</script>
<template>
  <section class="pilha pilha--md">
    <CabecalhoPagina
      titulo="Registro de auditoria"
      topico="consultar-auditoria"
      descricao="Quem fez o quê, quando e de onde."
    >
      <template #ajuda>
        <p>
          O registro é somente leitura: o sistema apenas acrescenta linhas, nunca altera nem apaga.
          Se pudesse ser alterado, deixaria de servir como prova do que aconteceu.
        </p>
      </template>
    </CabecalhoPagina>
    <BarraFiltros :ativos="filtrosAtivos" :pode-limpar="filtrosAtivos > 0" @limpar="limparFiltros">
      <CampoSelecao v-model="filtros.acao" rotulo="Ação" :opcoes="opcoesAcao" />
      <CampoSelecao v-model="filtros.entidade" rotulo="Registro" :opcoes="opcoesEntidade" />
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
    </BarraFiltros>
    <div v-if="erro" class="alerta alerta--erro falha" role="alert">
      <p>{{ erro }}</p>
      <button class="botao botao--secundario" type="button" @click="carregar">Tentar de novo</button>
    </div>
    <EstadoCarregando v-else-if="carregando && !registros.length" rotulo="Carregando o registro de auditoria…" />
    <div v-else-if="!registros.length" class="cartao estado">
      <p>
        {{ filtrosAtivos ? 'Nenhuma operação registrada para estes filtros.' : 'Nenhuma operação registrada ainda.' }}
      </p>
      <button v-if="filtrosAtivos" class="botao botao--secundario" type="button" @click="limparFiltros">
        Limpar filtros
      </button>
    </div>
    <ol v-else class="linha-do-tempo">
      <li v-for="registro in registros" :key="registro.id" class="evento">
        <div class="evento__cabecalho">
          <div class="pilha">
            <strong class="evento__acao">
              {{ rotuloDaAcao(registro.acao) }}
              <span v-if="!ACOES_DE_ACESSO.includes(registro.acao)" class="evento__entidade">
                {{ rotuloDaEntidade(registro.entidade) }}
                <span v-if="registro.titulo || registro.entidade_id" class="numero">
                  {{ registro.titulo ?? `#${registro.entidade_id}` }}
                </span>
              </span>
            </strong>
            <span class="texto-secundario">
              {{ registro.usuario?.nome ?? 'Usuário removido'
              }}<template v-if="registro.usuario?.email">, {{ registro.usuario.email }}</template>
            </span>
          </div>
          <div class="evento__meta">
            <time class="numero">{{ formatarMomento(registro.registrado_em) }}</time>
            <span class="numero texto-secundario">{{ registro.ip ?? '—' }}</span>
          </div>
        </div>
        <div v-if="registro.alteracoes.length && registro.acao === 'excluiu'" class="bloco">
          <p class="bloco__titulo">{{ comoEstavaAoSerExcluido(registro.entidade) }}</p>
          <dl class="valores">
            <div v-for="alteracao in registro.alteracoes" :key="alteracao.campo">
              <dt>{{ alteracao.rotulo ?? alteracao.campo }}</dt>
              <dd>{{ formatarValor(alteracao.de) }}</dd>
            </div>
          </dl>
        </div>
        <dl v-else-if="registro.alteracoes.length && ACOES_COM_VALORES.includes(registro.acao)" class="valores">
          <div v-for="alteracao in registro.alteracoes" :key="alteracao.campo">
            <dt>{{ alteracao.rotulo ?? alteracao.campo }}</dt>
            <dd>{{ formatarValor(alteracao.para) }}</dd>
          </div>
        </dl>
        <table v-else-if="registro.alteracoes.length" class="alteracoes">
          <caption class="apenas-leitor">Campos alterados</caption>
          <thead>
            <tr>
              <th scope="col">Campo</th>
              <th scope="col">De</th>
              <th scope="col">Para</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="alteracao in registro.alteracoes" :key="alteracao.campo">
              <td data-rotulo="Campo">{{ alteracao.rotulo ?? alteracao.campo }}</td>
              <td data-rotulo="De" class="alteracoes__de">{{ formatarValor(alteracao.de) }}</td>
              <td data-rotulo="Para" class="alteracoes__para">
                {{ formatarValor(alteracao.para) }}
              </td>
            </tr>
          </tbody>
        </table>
        <section v-if="registro.linhas?.itens?.length" class="bloco linhas" :aria-label="registro.linhas.titulo">
          <p class="bloco__titulo">{{ registro.linhas.titulo }}</p>
          <ul class="linhas__lista">
            <li v-for="(item, indice) in registro.linhas.itens" :key="indice" class="linha">
              <p class="linha__cabeca">
                <strong v-if="item.situacao" :class="['linha__situacao', `linha__situacao--${item.situacao}`]">
                  {{ ROTULOS_DE_SITUACAO[item.situacao] ?? item.situacao }}
                </strong>
                {{ item.descricao }}<template v-if="item.detalhe">: <span class="numero">{{ item.detalhe }}</span></template>
              </p>
              <ul v-if="item.mudancas.length" class="linha__mudancas">
                <li v-for="mudanca in item.mudancas" :key="mudanca.rotulo">
                  {{ mudanca.rotulo }}: de <span class="numero">{{ mudanca.de }}</span> para
                  <span class="numero">{{ mudanca.para }}</span>
                </li>
              </ul>
            </li>
          </ul>
        </section>
        <section
          v-if="registro.conferencia?.itens?.length"
          class="bloco conferencia"
          :aria-label="registro.conferencia.titulo"
        >
          <p class="bloco__titulo">{{ registro.conferencia.titulo }}</p>
          <ul class="linhas__lista">
            <li v-for="item in registro.conferencia.itens" :key="item.rotulo" class="linha">
              {{ item.rotulo }}: <span class="numero">{{ item.texto }}</span>
            </li>
          </ul>
        </section>
      </li>
    </ol>
    <PaginacaoSimples
      v-model="filtros.pagina"
      :ultima-pagina="paginacao.ultimaPagina"
      :total="paginacao.total"
    />
  </section>
</template>
<style scoped>
.estado {
  display: grid;
  justify-items: center;
  gap: var(--espaco-3);
  padding: 2.5rem 1rem;
  text-align: center;
  color: var(--cinza-500);
}

.linha-do-tempo {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  border-top: var(--traco-secao);
}

.evento {
  padding: var(--espaco-4) 0;
  border-bottom: 1px solid var(--borda);
}

.evento__cabecalho {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.evento__acao {
  font-size: var(--tipo-corpo);
}

.evento__entidade {
  font-weight: 500;
  color: var(--cinza-700);
}

.evento__meta {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  font-size: var(--tipo-rotulo);
  color: var(--cinza-700);
}

.valores {
  margin: 0.85rem 0 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 0.6rem 1.25rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--cinza-100);
}

.valores dt {
  font-size: var(--tipo-mini);
  font-weight: 700;
  letter-spacing: 0.02em;
  color: var(--cinza-500);
}

.valores dd {
  margin: 0.1rem 0 0;
  font-size: var(--tipo-rotulo);
  word-break: break-word;
}

.bloco {
  margin-top: 0.85rem;
  padding-top: 0.75rem;
  border-top: 1px solid var(--cinza-100);
}

.bloco .valores {
  margin-top: 0.35rem;
  padding-top: 0;
  border-top: none;
}

.bloco__titulo {
  margin: 0;
  font-size: var(--tipo-mini);
  font-weight: 700;
  letter-spacing: 0.02em;
  color: var(--cinza-500);
}

.linhas__lista {
  list-style: none;
  margin: 0.35rem 0 0;
  padding: 0;
  display: grid;
  gap: 0.5rem;
}

.linha {
  font-size: var(--tipo-rotulo);
  word-break: break-word;
}

.linha__cabeca {
  margin: 0;
}

.linha__situacao {
  margin-right: 0.35rem;
}

.linha__situacao--retirou {
  color: var(--vermelho-600);
}

.linha__situacao--incluiu {
  color: var(--verde-700);
}

.linha__mudancas {
  margin: 0.2rem 0 0;
  padding-left: 1.1rem;
}

.alteracoes {
  width: 100%;
  margin-top: 0.85rem;
  border-collapse: collapse;
  font-size: var(--tipo-rotulo);
}

.alteracoes th {
  padding: 0.4rem 0.6rem;
  text-align: left;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--cinza-300);
}

.alteracoes td {
  padding: 0.45rem 0.6rem;
  border-bottom: 1px solid var(--cinza-100);
  vertical-align: top;
  word-break: break-word;
}

.alteracoes__de {
  color: var(--vermelho-600);
  text-decoration: line-through;
}

.alteracoes__para {
  color: var(--verde-700);
  font-weight: 600;
}

@media (max-width: 640px) {
  .evento__meta {
    align-items: flex-start;
  }

  .alteracoes,
  .alteracoes tbody,
  .alteracoes tr,
  .alteracoes td {
    display: block;
    width: 100%;
  }

  .alteracoes thead {
    display: none;
  }

  .alteracoes tr {
    border: 1px solid var(--cinza-100);
    border-radius: var(--raio-sm);
    margin-top: 0.5rem;
    padding: 0.25rem;
  }

  .alteracoes td {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    border-bottom: none;
    text-align: right;
  }

  .alteracoes td::before {
    content: attr(data-rotulo);
    font-weight: 600;
    color: var(--cinza-500);
    text-align: left;
  }

  .linha {
    border: 1px solid var(--cinza-100);
    border-radius: var(--raio-sm);
    padding: 0.5rem;
  }
}
</style>
