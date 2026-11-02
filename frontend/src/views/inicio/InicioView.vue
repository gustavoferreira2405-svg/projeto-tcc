<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { mensagemDeErro } from '@/api/http'
import { inicioApi } from '@/api/inicio'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import { formatarData, formatarPrazo, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { dataNoFuso, FUSO, hoje } from '@/limites'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const dados = ref(null)
const erro = ref('')
const codigo = ref('')
const erroCodigo = ref('')

const primeiroNome = computed(() => (auth.usuario?.nome ?? '').trim().split(/\s+/)[0])

const acoes = computed(() =>
  [
    auth.pode('entradas.registrar') && {
      rotulo: 'Importar nota fiscal',
      ajuda: 'O recebimento vem preenchido pelo arquivo XML da nota.',
      para: { name: 'recebimentos.importar' },
    },
    auth.pode('entradas.registrar') && {
      rotulo: 'Registrar recebimento',
      ajuda: 'Matéria-prima que chegou sem o XML da nota.',
      para: { name: 'recebimentos', query: { novo: '1' } },
    },
    auth.pode('lotes.registrar') && {
      rotulo: 'Registrar lote',
      ajuda: 'O que foi produzido e o que foi usado.',
      para: { name: 'lotes.novo' },
    },
    auth.pode('saidas.registrar') && {
      rotulo: 'Registrar expedição',
      ajuda: 'Produto que saiu para um cliente.',
      para: { name: 'expedicoes.nova' },
    },
  ].filter(Boolean),
)

const avisos = computed(() => dados.value?.avisos ?? null)

const totalDeAvisos = computed(() =>
  avisos.value
    ? avisos.value.produto_vencendo.length + avisos.value.materia_prima_vencendo.length + avisos.value.entradas_paradas.length
    : 0,
)

const numerosDoDia = computed(() => {
  const hoje = dados.value?.hoje
  if (!hoje) return []
  return [
    { chave: 'entradas', rotulo: 'Recebimentos', ...hoje.entradas },
    { chave: 'lotes', rotulo: 'Lotes', ...hoje.lotes },
    { chave: 'saidas', rotulo: 'Expedições', ...hoje.saidas },
  ]
})

const tipos = { entrada: 'Recebimento', lote: 'Lote', saida: 'Expedição' }

function verRegistro(registro) {
  if (registro.tipo === 'lote') return { name: 'lotes.detalhe', params: { id: registro.id } }
  if (registro.tipo === 'saida') return { name: 'expedicoes.detalhe', params: { id: registro.id } }
  return { name: 'recebimentos' }
}

function corrigirRegistro(registro) {
  if (registro.tipo === 'lote') return { name: 'lotes.editar', params: { id: registro.id } }
  if (registro.tipo === 'saida') return { name: 'expedicoes.editar', params: { id: registro.id } }
  return { name: 'recebimentos', query: { editar: registro.id } }
}

function quando(registro) {
  if (!registro.registrado_em) return ''
  const data = new Date(registro.registrado_em)
  const hora = data.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit', timeZone: FUSO })
  const mesmoDia = dataNoFuso(data) === hoje()
  return mesmoDia ? `hoje às ${hora}` : `${data.toLocaleDateString('pt-BR', { timeZone: FUSO })} às ${hora}`
}

function consultarLote() {
  const valor = codigo.value.trim().toUpperCase()
  if (!valor) {
    erroCodigo.value = 'Digite o código que está na etiqueta do lote.'
    return
  }
  erroCodigo.value = ''
  router.push({ name: 'rastreabilidade', query: { modo: 'montante', codigo: valor } })
}

async function carregar() {
  erro.value = ''
  try {
    dados.value = await inicioApi.obter()
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar o início.')
  }
}

onMounted(carregar)
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Início</h1>
      <p class="texto-secundario">Olá, {{ primeiroNome }}. O que você vai registrar agora?</p>
    </header>

    <nav class="rapidas" aria-label="Ações rápidas">
      <RouterLink v-for="acao in acoes" :key="acao.rotulo" class="rapida" :to="acao.para">
        <strong class="rapida__rotulo">{{ acao.rotulo }}</strong>
        <span class="rapida__ajuda">{{ acao.ajuda }}</span>
      </RouterLink>
    </nav>

    <form class="consulta" role="search" novalidate @submit.prevent="consultarLote">
      <CampoTexto
        v-model="codigo"
        rotulo="Consultar lote pelo código"
        :erro="erroCodigo"
        ajuda="O código está na etiqueta do produto, por exemplo PAC-20260617-001."
      />
      <button class="botao botao--secundario" type="submit">Consultar lote</button>
    </form>

    <div v-if="erro" class="alerta alerta--erro falha" role="alert">
      <p>{{ erro }}</p>
      <button class="botao botao--secundario" type="button" @click="carregar">Tentar de novo</button>
    </div>
    <EstadoCarregando v-else-if="!dados" rotulo="Carregando o início…" />

    <template v-else>
      <section v-if="totalDeAvisos" class="quadro-atencao pilha pilha--sm" aria-labelledby="inicio-avisos">
        <div class="secao-cab">
          <h2 id="inicio-avisos" class="quadro-atencao__titulo">Precisa de atenção</h2>
          <span class="secao-cab__meta">{{ plural(totalDeAvisos, 'aviso', 'avisos') }}</span>
        </div>
        <ul class="avisos">
          <li v-for="item in avisos.produto_vencendo" :key="`p${item.lote_id}`">
            Lote <EtiquetaLote :codigo="item.codigo_lote" :lote-id="item.lote_id" /> de {{ item.produto?.nome }},
            {{ formatarQuantidade(item.saldo, item.unidade_medida) }} na agroindústria,
            <strong>{{ formatarPrazo(item.dias_para_vencer) }}</strong>.
          </li>
          <li v-for="item in avisos.materia_prima_vencendo" :key="`m${item.recebimento_id}`">
            Matéria-prima <EtiquetaLote :codigo="item.numero_lote" origem /> de {{ item.materia_prima?.nome }},
            {{ formatarQuantidade(item.saldo, item.materia_prima?.unidade_medida) }} em estoque,
            <strong>{{ formatarPrazo(item.dias_para_vencer) }}</strong>.
          </li>
          <li v-for="item in avisos.entradas_paradas" :key="`e${item.recebimento_id}`">
            Recebimento <EtiquetaLote :codigo="item.numero_lote" origem /> de {{ item.materia_prima?.nome }} parado
            há <strong>{{ plural(item.dias_parada, 'dia', 'dias') }}</strong>, com
            {{ formatarQuantidade(item.saldo, item.materia_prima?.unidade_medida) }} sem uso.
          </li>
        </ul>
      </section>
      <p v-else class="texto-secundario">
        Nenhum lote vencendo nos próximos {{ avisos.dias_para_alerta_de_validade }} dias e nenhum recebimento parado há
        mais de {{ avisos.dias_para_entrada_parada }} dias.
      </p>

      <section class="pilha pilha--sm" aria-labelledby="inicio-hoje">
        <div class="secao-cab">
          <h2 id="inicio-hoje">Hoje</h2>
          <span class="secao-cab__meta">{{ formatarData(dados.hoje.data) }}, registros de toda a equipe</span>
        </div>
        <dl class="hoje">
          <div v-for="numero in numerosDoDia" :key="numero.chave" class="hoje__item">
            <dt>{{ numero.rotulo }}</dt>
            <dd class="hoje__valor numero">{{ numero.quantidade }}</dd>
            <dd v-for="total in numero.por_unidade" :key="total.unidade_medida" class="hoje__nota numero">
              {{ formatarQuantidade(total.total, total.unidade_medida) }}
            </dd>
            <dd v-if="!numero.por_unidade.length" class="hoje__nota">nada registrado ainda</dd>
          </div>
        </dl>
      </section>

      <section class="pilha pilha--sm" aria-labelledby="inicio-meus">
        <div class="secao-cab">
          <h2 id="inicio-meus">Meus últimos registros</h2>
        </div>
        <ul v-if="dados.meus_registros.length" class="registros">
          <li v-for="registro in dados.meus_registros" :key="`${registro.tipo}${registro.id}`" class="registro">
            <span class="registro__tipo">{{ tipos[registro.tipo] }}</span>
            <span class="registro__texto">
              <strong>{{ registro.descricao }}</strong>
              <span class="texto-secundario">
                {{ registro.referencia ? `${registro.referencia}, ` : '' }}{{ formatarQuantidade(registro.quantidade, registro.unidade_medida) }}, {{ quando(registro) }}
              </span>
            </span>
            <span class="registro__acoes">
              <RouterLink class="botao-link" :to="verRegistro(registro)">Ver</RouterLink>
              <RouterLink v-if="registro.pode_corrigir" class="botao-link" :to="corrigirRegistro(registro)">Corrigir</RouterLink>
            </span>
          </li>
        </ul>
        <p v-else class="texto-secundario">Você ainda não registrou nada. Comece por uma das ações acima.</p>
        <p class="nota-tabela">
          Você pode corrigir o que registrou hoje enquanto ainda não foi usado na etapa seguinte. Depois disso,
          peça a correção ao gerente.
        </p>
      </section>
    </template>
  </section>
</template>

<style scoped>
.rapidas {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr));
  gap: var(--espaco-3);
}

.rapida {
  display: grid;
  gap: var(--espaco-1);
  min-height: 88px;
  padding: var(--espaco-4);
  border: 1px solid var(--verde-700);
  border-radius: var(--raio);
  background: var(--verde-700);
  color: var(--branco);
  text-decoration: none;
}

.rapida:hover {
  background: var(--verde-900);
  border-color: var(--verde-900);
}

.rapida:focus-visible {
  outline: 3px solid var(--verde-500);
  outline-offset: 2px;
}

.rapida__rotulo {
  font-size: var(--tipo-subtitulo);
  font-stretch: var(--largura-titulo);
  font-weight: 720;
}

.rapida__ajuda {
  font-size: var(--tipo-rotulo);
  color: var(--verde-100);
}

.consulta {
  display: flex;
  align-items: flex-start;
  flex-wrap: wrap;
  gap: var(--espaco-3);
  max-width: 44rem;
}

.consulta :deep(.campo) {
  flex: 1 1 18rem;
}

.consulta .botao {
  margin-top: 1.6rem;
}

.avisos {
  display: grid;
  gap: var(--espaco-2);
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: var(--tipo-compacto);
  line-height: 1.7;
}

.avisos li + li {
  padding-top: var(--espaco-2);
  border-top: 1px solid var(--atencao-borda);
}

.hoje {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin: 0;
}

.hoje__item {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
  padding: var(--espaco-3) var(--espaco-4);
}

.hoje__item:first-child {
  padding-left: 0;
}

.hoje__item + .hoje__item {
  border-left: 1px solid var(--borda);
}

.hoje dt {
  font-size: var(--tipo-rotulo);
  font-weight: 600;
  color: var(--cinza-700);
}

.hoje dd {
  margin: 0;
}

.hoje__valor {
  font-size: var(--tipo-destaque);
  font-stretch: var(--largura-titulo);
  font-weight: var(--peso-titulo);
  line-height: 1.1;
}

.hoje__nota {
  font-size: var(--tipo-rotulo);
  color: var(--cinza-500);
}

.registros {
  margin: 0;
  padding: 0;
  list-style: none;
}

.registro {
  display: grid;
  grid-template-columns: 6.5rem minmax(0, 1fr) auto;
  align-items: center;
  gap: var(--espaco-3);
  min-height: 56px;
  padding: var(--espaco-2) 0;
  border-bottom: 1px solid var(--cinza-100);
}

.registro__tipo {
  font-size: var(--tipo-meta);
  font-weight: 700;
  color: var(--cinza-700);
}

.registro__texto {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.registro__acoes {
  display: flex;
  gap: var(--espaco-1);
}

@media (max-width: 720px) {
  .consulta .botao {
    width: 100%;
    margin-top: 0;
  }

  .hoje {
    grid-template-columns: 1fr;
  }

  .hoje__item {
    padding: var(--espaco-3) 0;
  }

  .hoje__item + .hoje__item {
    border-left: none;
    border-top: 1px solid var(--borda);
  }

  .registro {
    grid-template-columns: minmax(0, 1fr);
    gap: var(--espaco-1);
  }
}
</style>
