<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import { rastreabilidadeApi } from '@/api/rastreabilidade'
import ImprimirEtiquetas from '@/components/etiquetas/ImprimirEtiquetas.vue'
import BotaoPdfDoLote from '@/components/rastreabilidade/BotaoPdfDoLote.vue'
import ComoFunciona from '@/components/ui/ComoFunciona.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import LinkVoltar from '@/components/ui/LinkVoltar.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarPrazo,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { diasAte } from '@/limites'
import { useAvisosStore } from '@/stores/avisos'

const route = useRoute()
const router = useRouter()

const lote = ref(null)
const destinos = ref(null)
const saldoProduto = computed(() => Number(lote.value?.saldo_produto ?? lote.value?.quantidade_produzida ?? 0))
const carregando = ref(true)
const erro = ref('')

const confirmandoExclusao = ref(false)
const excluindo = ref(false)
const erroExclusao = ref('')

const imprimindoEtiquetas = ref(false)
const etiquetasDoLote = computed(() =>
  lote.value ? [{ id: lote.value.id, codigo: lote.value.codigo_lote, nome: lote.value.produto?.nome ?? '' }] : [],
)

const materiaPrimaPrincipal = computed(
  () => lote.value?.materias_primas?.find((mp) => mp.principal) ?? null,
)

const rendimentoAcimaDeCem = computed(() => Number(lote.value?.indicadores?.rendimento_pct) > 100)

function procedenciaCurta(mp) {
  const procedencia = (mp.procedencia ?? '').trim()
  const fornecedor = (mp.fornecedor?.nome ?? '').trim()

  if (!procedencia) return ''
  if (!fornecedor || !procedencia.startsWith(fornecedor)) return procedencia

  const resto = procedencia.slice(fornecedor.length).replace(/^[\s\-–,]+/, '')

  return resto || ''
}

const diasParaVencer = computed(() => diasAte(lote.value?.data_validade))

const avisoDeValidade = computed(() => {
  if (diasParaVencer.value === null || saldoProduto.value <= 0 || diasParaVencer.value > 30) return ''
  return formatarPrazo(diasParaVencer.value)
})

const veCustos = computed(() => Boolean(lote.value?.custos_calculados))

const larguraDoRendimento = computed(() => {
  const pct = lote.value?.indicadores?.rendimento_pct
  if (pct === null || pct === undefined) return '0%'
  return `${Math.min(100, Math.max(0, Number(pct)))}%`
})

async function carregar() {
  carregando.value = true
  erro.value = ''
  try {
    lote.value = await lotesApi.obter(route.params.id)
    rastreabilidadeApi
      .montante(lote.value.codigo_lote)
      .then((percurso) => (destinos.value = percurso.destinos ?? []))
      .catch(() => (destinos.value = []))
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar este lote.')
  } finally {
    carregando.value = false
  }
}

async function excluir() {
  excluindo.value = true
  erroExclusao.value = ''
  try {
    await lotesApi.excluir(lote.value.id)
    useAvisosStore().avisar(`Lote ${lote.value.codigo_lote} excluído das consultas.`)
    router.push({ name: 'lotes' })
  } catch (e) {
    erroExclusao.value = mensagemDeErro(e, 'Não foi possível excluir o lote.')
  } finally {
    excluindo.value = false
  }
}

onMounted(carregar)
</script>
<template>
  <section class="pilha pilha--md">
    <h1 v-if="!lote || carregando || erro" class="apenas-leitor">Lote de produção</h1>
    <EstadoCarregando v-if="carregando" forma="pagina" rotulo="Carregando o lote…" />
    <div v-else-if="erro" class="alerta alerta--erro falha" role="alert">
      <p>{{ erro }}</p>
      <button class="botao botao--secundario" type="button" @click="carregar">Tentar de novo</button>
    </div>
    <template v-else-if="lote">
      <header class="cabecalho">
        <div class="pilha">
          <LinkVoltar :para="{ name: 'lotes' }">Lotes de produção</LinkVoltar>
          <h1 class="titulo-lote"><EtiquetaLote :codigo="lote.codigo_lote" grande /></h1>
          <p class="cabecalho__produto">{{ lote.produto?.nome }}</p>
          <ComoFunciona topico="imprimir-etiquetas">
            <p>
              A ficha mostra o que foi registrado para este lote: as matérias-primas, os recebimentos
              de onde vieram e para quem o lote foi expedido.
            </p>
            <p>
              A etiqueta do lote traz o código e o QR Code. Cole nas caixas ou no palete do produto
              pronto. Na expedição, ler a etiqueta acrescenta o lote. Na rastreabilidade, abre a
              consulta por lote de produção.
            </p>
          </ComoFunciona>
        </div>
        <div class="cabecalho__acoes">
          <BotaoPdfDoLote :codigo-lote="lote.codigo_lote" secundario />
          <button
            v-if="lote.acoes?.etiqueta"
            class="botao botao--secundario"
            type="button"
            @click="imprimindoEtiquetas = true"
          >
            Imprimir etiquetas
          </button>
          <RouterLink
            v-if="lote.acoes?.editar"
            class="botao botao--secundario"
            :to="{ name: 'lotes.editar', params: { id: lote.id } }"
          >
            Editar
          </RouterLink>
          <button
            v-if="lote.acoes?.excluir"
            class="botao botao--perigo"
            type="button"
            @click="confirmandoExclusao = true"
          >
            Excluir
          </button>
        </div>
      </header>

      <dl class="fatos">
        <div>
          <dt>Produzido</dt>
          <dd class="numero">{{ formatarQuantidade(lote.quantidade_produzida, lote.unidade_medida) }}</dd>
        </div>
        <div>
          <dt>Fabricação</dt>
          <dd class="numero">{{ formatarData(lote.data_fabricacao) }}</dd>
        </div>
        <div>
          <dt>Validade</dt>
          <dd>
            <span class="numero">{{ formatarData(lote.data_validade, 'não informada') }}</span>
            <span v-if="avisoDeValidade" class="etiqueta etiqueta--alerta">{{ avisoDeValidade }}</span>
          </dd>
        </div>
        <div>
          <dt>Na agroindústria</dt>
          <dd class="numero">
            <template v-if="saldoProduto > 0">
              {{ formatarQuantidade(saldoProduto, lote.unidade_medida) }}
            </template>
            <template v-else>totalmente expedido</template>
          </dd>
        </div>
        <div>
          <dt>Registrado por</dt>
          <dd>{{ lote.registrado_por?.nome ?? '—' }}</dd>
        </div>
      </dl>
      <p v-if="lote.observacoes" class="observacoes">
        <strong>Observações.</strong> {{ lote.observacoes }}
      </p>

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Indicadores deste lote</h2>
            <p class="texto-secundario">
              Nenhum destes valores foi digitado. Todos são calculados a partir do registro do
              lote, a cada consulta.
            </p>
          </div>
          <dl class="regua">
            <div class="regua__linha">
              <div v-if="veCustos" class="regua__item">
                <dt>Custo de matéria-prima</dt>
                <dd class="regua__valor regua__valor--destaque numero">
                  {{ formatarMoeda(lote.custos_calculados?.custo_materia_prima) }}
                </dd>
                <dd class="regua__nota">apurado por medição: quantidade consumida × preço pago</dd>
              </div>
              <div v-if="veCustos" class="regua__item">
                <dt>Custo de matéria-prima por {{ lote.unidade_medida }}</dt>
                <dd class="regua__valor regua__valor--destaque numero">
                  {{ formatarMoeda(lote.custos_calculados?.custo_unitario) }}
                </dd>
                <dd class="regua__nota">custo total ÷ quantidade produzida</dd>
              </div>
              <div class="regua__item">
                <dt>Rendimento</dt>
                <dd class="regua__valor regua__valor--destaque numero">
                  {{ formatarPercentual(lote.indicadores?.rendimento_pct) }}
                </dd>
                <dd v-if="lote.indicadores?.rendimento_pct !== null" class="barra" aria-hidden="true">
                  <span class="barra__preenchida" :style="{ width: larguraDoRendimento }" />
                </dd>
                <dd class="regua__nota">
                  {{ formatarPercentual(lote.indicadores?.desperdicio_pct) }} de perda, sobre
                  {{ formatarQuantidade(lote.indicadores?.materia_prima_principal, materiaPrimaPrincipal?.materia_prima?.unidade_medida) }}
                  de {{ materiaPrimaPrincipal?.materia_prima?.nome ?? 'matéria-prima principal' }}
                </dd>
              </div>
            </div>
          </dl>
          <p v-if="rendimentoAcimaDeCem" class="alerta alerta--atencao">
            <strong class="alerta__rotulo">Atenção.</strong>
            Rendimento acima de 100%: saiu mais produto do que entrou de matéria-prima principal.
            Isso é normal quando há adição de água ou de outros insumos, mas vale conferir se a
            matéria-prima principal está marcada corretamente.
          </p>
        </div>
      </div>

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Matérias-primas e procedência</h2>
            <p class="texto-secundario">
              É esta lista que permite reconstituir a origem do lote em caso de recall.
            </p>
          </div>
          <div class="tabela-area">
            <table class="tabela">
              <thead>
                <tr>
                  <th scope="col">Matéria-prima</th>
                  <th scope="col">Lote de origem</th>
                  <th scope="col">Origem</th>
                  <th scope="col" class="direita">Quantidade</th>
                  <th v-if="veCustos" scope="col" class="direita">Custo unitário</th>
                  <th v-if="veCustos" scope="col" class="direita">Custo</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="mp in lote.materias_primas" :key="mp.id">
                  <td data-rotulo="Matéria-prima">
                    <span>
                      {{ mp.materia_prima?.nome }}
                      <span v-if="mp.principal" class="etiqueta">principal</span>
                    </span>
                  </td>
                  <td data-rotulo="Lote de origem"><EtiquetaLote :codigo="mp.lote_mp" origem /></td>
                  <td data-rotulo="Origem" class="origem">
                    <span>{{ mp.fornecedor?.nome ?? 'Fornecedor não informado' }}</span>
                    <span v-if="mp.recebimento_codigo" class="origem__procedencia">
                      Recebimento <span class="numero">{{ mp.recebimento_codigo }}</span>
                    </span>
                    <span v-if="procedenciaCurta(mp)" class="origem__procedencia">
                      {{ procedenciaCurta(mp) }}
                    </span>
                    <span v-if="mp.documento_fiscal" class="origem__procedencia">
                      Nota de compra: <span class="numero">{{ mp.documento_fiscal }}</span>
                    </span>
                  </td>
                  <td data-rotulo="Quantidade" class="direita numero">
                    {{ formatarQuantidade(mp.quantidade_utilizada, mp.materia_prima?.unidade_medida) }}
                  </td>
                  <td v-if="veCustos" data-rotulo="Custo unitário" class="direita numero">
                    {{ formatarMoeda(mp.custo_unitario) }}
                  </td>
                  <td v-if="veCustos" data-rotulo="Custo" class="direita numero">
                    {{ formatarMoeda(mp.custo_total) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Destino</h2>
            <p class="texto-secundario">Para quem este lote foi expedido.</p>
          </div>
          <EstadoCarregando v-if="destinos === null" :quantidade="2" rotulo="Carregando as expedições deste lote…" />
          <p v-else-if="!destinos.length" class="texto-secundario">
            Nenhuma expedição registrada para este lote.
            <RouterLink :to="{ name: 'expedicoes.nova' }">Registrar expedição</RouterLink>
          </p>
          <div v-else class="tabela-area">
            <table class="tabela">
              <thead>
                <tr>
                  <th scope="col">Data</th>
                  <th scope="col">Cliente</th>
                  <th scope="col">Nota fiscal</th>
                  <th scope="col" class="direita">Quantidade</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="destino in destinos" :key="destino.expedicao_id">
                  <td data-rotulo="Data" class="numero">{{ formatarData(destino.data_expedicao) }}</td>
                  <td data-rotulo="Cliente">
                    <span>
                      {{ destino.cliente?.nome }}
                      <span v-if="destino.cliente?.localidade" class="texto-secundario">
                        {{ destino.cliente.localidade }}
                      </span>
                    </span>
                  </td>
                  <td data-rotulo="Nota fiscal">
                    <RouterLink
                      class="numero"
                      :to="{ name: 'expedicoes.detalhe', params: { id: destino.expedicao_id } }"
                    >
                      {{ destino.documento_fiscal || `Expedição ${destino.expedicao_id}` }}
                    </RouterLink>
                  </td>
                  <td data-rotulo="Quantidade" class="direita numero">
                    {{ formatarQuantidade(destino.quantidade, lote.unidade_medida) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <ImprimirEtiquetas
        :aberto="imprimindoEtiquetas"
        tipo="lotes"
        :registros="etiquetasDoLote"
        @fechar="imprimindoEtiquetas = false"
      />

      <ModalDialogo
        :aberto="confirmandoExclusao"
        titulo="Excluir lote"
        largura-maxima="460px"
        @fechar="confirmandoExclusao = false"
      >
        <div class="pilha pilha--sm">
          <p v-if="erroExclusao" class="alerta alerta--erro" role="alert">{{ erroExclusao }}</p>
          <p>
            Excluir o lote <strong class="numero">{{ lote.codigo_lote }}</strong> das consultas?
          </p>
          <p class="alerta alerta--info">
            O lote sai das listagens e dos indicadores, mas permanece no banco de dados. Apagar de
            verdade romperia a rastreabilidade de um produto que já pode ter saído da fábrica.
          </p>
        </div>
        <template #acoes>
          <button class="botao botao--secundario" type="button" @click="confirmandoExclusao = false">
            Cancelar
          </button>
          <button class="botao botao--perigo" type="button" :disabled="excluindo" @click="excluir">
            {{ excluindo ? 'Excluindo…' : 'Excluir' }}
          </button>
        </template>
      </ModalDialogo>
    </template>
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

.titulo-lote {
  margin: var(--espaco-1) 0;
  font-size: var(--tipo-corpo);
  line-height: 1;
}

.cabecalho__produto {
  font-size: var(--tipo-secao);
  font-stretch: var(--largura-titulo);
  font-weight: 650;
}

.cabecalho__acoes {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 0.6rem;
}

.cabecalho__acoes .botao {
  text-decoration: none;
}

.fatos {
  display: flex;
  flex-wrap: wrap;
  gap: var(--espaco-3) var(--espaco-6);
  margin: 0;
  padding: var(--espaco-3) 0;
  border-top: 1px solid var(--borda);
  border-bottom: 1px solid var(--borda);
}

.fatos dt {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.fatos dd {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: var(--espaco-2);
  margin: 0.15rem 0 0;
  font-weight: 600;
}

.fatos .etiqueta {
  margin-left: 0;
}

.observacoes {
  max-width: 68ch;
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
}

.origem > span {
  display: block;
}

.origem__procedencia {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

@media (max-width: 720px) {
  .fatos {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .cabecalho__acoes {
    width: 100%;
  }

  .cabecalho__acoes > * {
    flex: 1;
  }

  .cabecalho__acoes > :first-child {
    flex-basis: 100%;
  }
}
</style>
