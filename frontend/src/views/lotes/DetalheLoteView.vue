<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import { rastreabilidadeApi } from '@/api/rastreabilidade'
import BotaoPdfDoLote from '@/components/rastreabilidade/BotaoPdfDoLote.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import LinkVoltar from '@/components/ui/LinkVoltar.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { useAvisosStore } from '@/stores/avisos'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const lote = ref(null)
const destinos = ref(null)
const saldoProduto = computed(() => Number(lote.value?.saldo_produto ?? lote.value?.quantidade_produzida ?? 0))
const carregando = ref(true)
const erro = ref('')

const confirmandoExclusao = ref(false)
const excluindo = ref(false)
const erroExclusao = ref('')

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
          <p class="texto-secundario">
            {{ lote.produto?.nome }} ·
            {{ formatarQuantidade(lote.quantidade_produzida, lote.unidade_medida) }} ·
            fabricado em {{ formatarData(lote.data_fabricacao) }}
          </p>
        </div>
        <div class="cabecalho__acoes">
          <BotaoPdfDoLote :codigo-lote="lote.codigo_lote" secundario />
          <RouterLink
            v-if="auth.gerenciaCadastros"
            class="botao botao--secundario"
            :to="{ name: 'lotes.editar', params: { id: lote.id } }"
          >
            Editar
          </RouterLink>
          <button
            v-if="auth.usuario?.perfil === 'admin'"
            class="botao botao--perigo"
            type="button"
            @click="confirmandoExclusao = true"
          >
            Excluir
          </button>
        </div>
      </header>
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <div class="pilha">
            <h2>Indicadores deste lote</h2>
            <p class="texto-secundario">
              Nenhum destes valores foi digitado. Todos são calculados a partir do registro do
              lote, a cada consulta.
            </p>
          </div>
          <div class="cartoes">
            <div class="metrica">
              <span class="metrica__rotulo">Custo de matéria-prima</span>
              <strong class="metrica__valor numero">
                {{ formatarMoeda(lote.custos_calculados?.custo_materia_prima) }}
              </strong>
              <span class="metrica__nota">
                apurado por medição: quantidade consumida × preço pago
              </span>
            </div>
            <div class="metrica">
              <span class="metrica__rotulo">Custo de matéria-prima por {{ lote.unidade_medida }}</span>
              <strong class="metrica__valor numero">
                {{ formatarMoeda(lote.custos_calculados?.custo_unitario) }}
              </strong>
              <span class="metrica__nota">custo total ÷ quantidade produzida</span>
            </div>
            <div class="metrica">
              <span class="metrica__rotulo">Rendimento</span>
              <strong class="metrica__valor numero">
                {{ formatarPercentual(lote.indicadores?.rendimento_pct) }}
              </strong>
              <div v-if="lote.indicadores?.rendimento_pct !== null" class="barra">
                <span class="barra__preenchida" :style="{ width: larguraDoRendimento }" />
              </div>
              <span class="metrica__nota">
                {{ formatarPercentual(lote.indicadores?.desperdicio_pct) }} de perda, sobre
                {{ formatarQuantidade(lote.indicadores?.materia_prima_principal, materiaPrimaPrincipal?.materia_prima?.unidade_medida) }}
                de {{ materiaPrimaPrincipal?.materia_prima?.nome ?? 'matéria-prima principal' }}
              </span>
            </div>
          </div>
          <p v-if="rendimentoAcimaDeCem" class="alerta alerta--atencao">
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
                  <th scope="col" class="direita">Custo unitário</th>
                  <th scope="col" class="direita">Custo</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="mp in lote.materias_primas" :key="mp.id">
                  <td data-rotulo="Matéria-prima">
                    {{ mp.materia_prima?.nome }}
                    <span v-if="mp.principal" class="etiqueta">principal</span>
                  </td>
                  <td data-rotulo="Lote de origem"><EtiquetaLote :codigo="mp.lote_mp" origem /></td>
                  <td data-rotulo="Origem" class="origem">
                    <span>{{ mp.fornecedor?.nome ?? 'Fornecedor não informado' }}</span>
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
                  <td data-rotulo="Custo unitário" class="direita numero">
                    {{ formatarMoeda(mp.custo_unitario) }}
                  </td>
                  <td data-rotulo="Custo" class="direita numero">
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
          <div class="destino__topo">
            <div class="pilha">
              <h2>Destino</h2>
              <p class="texto-secundario">Para quem este lote foi expedido.</p>
            </div>
            <p class="destino__saldo" :class="{ 'destino__saldo--zerado': saldoProduto <= 0 }">
              <template v-if="saldoProduto > 0">
                Na agroindústria:
                <strong class="numero">{{ formatarQuantidade(saldoProduto, lote.unidade_medida) }}</strong>
              </template>
              <template v-else>Totalmente expedido</template>
            </p>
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
                    {{ destino.cliente?.nome }}
                    <span v-if="destino.cliente?.localidade" class="texto-secundario">
                      · {{ destino.cliente.localidade }}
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
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Ficha do lote</h2>
          <dl class="ficha">
            <div><dt>Código</dt><dd class="numero">{{ lote.codigo_lote }}</dd></div>
            <div><dt>Produto</dt><dd>{{ lote.produto?.nome }}</dd></div>
            <div>
              <dt>Quantidade produzida</dt>
              <dd class="numero">
                {{ formatarQuantidade(lote.quantidade_produzida, lote.unidade_medida) }}
              </dd>
            </div>
            <div><dt>Fabricação</dt><dd>{{ formatarData(lote.data_fabricacao) }}</dd></div>
            <div><dt>Validade</dt><dd>{{ formatarData(lote.data_validade) }}</dd></div>
            <div><dt>Registrado por</dt><dd>{{ lote.registrado_por?.nome ?? '—' }}</dd></div>
            <div v-if="lote.observacoes" class="ficha__larga">
              <dt>Observações</dt><dd>{{ lote.observacoes }}</dd>
            </div>
          </dl>
        </div>
      </div>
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

.cabecalho__acoes {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: 0.6rem;
}

.cabecalho__acoes .botao {
  text-decoration: none;
}

.cartoes {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  border-top: 1px solid var(--borda);
}

.metrica {
  display: flex;
  flex-direction: column;
  gap: var(--espaco-1);
  min-width: 0;
  padding: var(--espaco-4) var(--espaco-5) 0 0;
}

.metrica + .metrica {
  padding-left: var(--espaco-5);
  border-left: 1px solid var(--borda);
}

.metrica__rotulo {
  font-size: var(--tipo-rotulo);
  font-weight: 600;
  color: var(--cinza-700);
}

.metrica__valor {
  font-size: var(--tipo-titulo);
  font-weight: 700;
  letter-spacing: -0.02em;
  color: var(--cinza-900);
}

.metrica__nota {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.origem {
  display: flex;
  flex-direction: column;
  gap: 0.1rem;
}

.destino__topo {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 0.75rem;
}

.destino__saldo {
  padding: 0.45rem 0.8rem;
  border-radius: var(--raio-sm);
  background: var(--laranja-100);
  font-size: var(--tipo-compacto);
}

.destino__saldo--zerado {
  background: var(--cinza-100);
  color: var(--cinza-700);
}

.origem__procedencia {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

@media (max-width: 860px) {
  .cartoes {
    grid-template-columns: 1fr;
  }

  .metrica,
  .metrica + .metrica {
    padding: var(--espaco-3) 0;
    border-left: 0;
  }

  .metrica + .metrica {
    border-top: 1px solid var(--borda);
  }
}

.tabela-area {
  overflow-x: auto;
}

.tabela {
  width: 100%;
  border-collapse: collapse;
  font-size: var(--tipo-compacto);
}

.tabela th {
  padding: 0.6rem 0.75rem;
  text-align: left;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--cinza-300);
  white-space: nowrap;
}

.tabela td {
  padding: 0.75rem;
  border-bottom: 1px solid var(--cinza-100);
}

.direita {
  text-align: right;
}

.ficha {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.ficha dt {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.ficha dd {
  margin: 0.15rem 0 0;
}

.ficha__larga {
  grid-column: 1 / -1;
}

@media (max-width: 720px) {
  .tabela,
  .tabela tbody,
  .tabela tr,
  .tabela td {
    display: block;
    width: 100%;
  }

  .tabela thead {
    display: none;
  }

  .tabela tr {
    border: 1px solid var(--cinza-300);
    border-radius: var(--raio);
    margin-bottom: 0.75rem;
    padding: 0.35rem 0.25rem;
  }

  .tabela td {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    border-bottom: none;
    text-align: right;
    padding: 0.5rem 0.75rem;
  }

  .tabela td::before {
    content: attr(data-rotulo);
    font-size: var(--tipo-meta);
    font-weight: 600;
    color: var(--cinza-500);
    text-align: left;
  }

  .cabecalho__acoes {
    width: 100%;
  }

  .cabecalho__acoes .botao {
    flex: 1;
  }
}
</style>
