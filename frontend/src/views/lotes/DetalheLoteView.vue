<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { mensagemDeErro } from '@/api/http'
import { lotesApi } from '@/api/lotes'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import {
  formatarData,
  formatarMoeda,
  formatarPercentual,
  formatarQuantidade,
} from '@/composables/useFormatacao'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()

const lote = ref(null)
const carregando = ref(true)
const erro = ref('')

const confirmandoExclusao = ref(false)
const excluindo = ref(false)
const erroExclusao = ref('')

const materiaPrimaPrincipal = computed(
  () => lote.value?.materias_primas?.find((mp) => mp.principal) ?? null,
)

const rendimentoAcimaDeCem = computed(() => Number(lote.value?.indicadores?.rendimento_pct) > 100)

async function carregar() {
  carregando.value = true
  erro.value = ''
  try {
    lote.value = await lotesApi.obter(route.params.id)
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
    <p v-if="carregando" class="texto-secundario">Carregando…</p>
    <p v-else-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>

    <template v-else-if="lote">
      <header class="cabecalho">
        <div class="pilha">
          <RouterLink class="voltar" :to="{ name: 'lotes' }">← Lotes de produção</RouterLink>
          <h1 class="numero">{{ lote.codigo_lote }}</h1>
          <p class="texto-secundario">
            {{ lote.produto?.nome }} ·
            {{ formatarQuantidade(lote.quantidade_produzida, lote.unidade_medida) }} ·
            fabricado em {{ formatarData(lote.data_fabricacao) }}
          </p>
        </div>

        <div class="cabecalho__acoes">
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

      <!-- ============================================ Indicadores derivados -->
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
              <span class="metrica__rotulo">Custo total</span>
              <strong class="metrica__valor numero">
                {{ formatarMoeda(lote.custos_calculados?.custo_total) }}
              </strong>
              <span class="metrica__nota">
                apurado {{ formatarMoeda(lote.custos_calculados?.custo_materia_prima) }} + atribuído
                {{ formatarMoeda(lote.custos_calculados?.custo_outros) }}
              </span>
            </div>

            <div class="metrica">
              <span class="metrica__rotulo">Custo por {{ lote.unidade_medida }}</span>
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
              <span class="metrica__nota">
                sobre
                {{ formatarQuantidade(lote.indicadores?.materia_prima_principal, materiaPrimaPrincipal?.materia_prima?.unidade_medida) }}
                de {{ materiaPrimaPrincipal?.materia_prima?.nome ?? '—' }}
              </span>
            </div>

            <div class="metrica">
              <span class="metrica__rotulo">Desperdício</span>
              <strong class="metrica__valor numero">
                {{ formatarPercentual(lote.indicadores?.desperdicio_pct) }}
              </strong>
              <span class="metrica__nota">complementar do rendimento</span>
            </div>
          </div>

          <p v-if="rendimentoAcimaDeCem" class="alerta alerta--atencao">
            Rendimento acima de 100%: saiu mais produto do que entrou de matéria-prima principal.
            Isso é normal quando há adição de água ou de outros insumos, mas vale conferir se a
            matéria-prima principal está marcada corretamente.
          </p>
        </div>
      </div>

      <!-- ================================================ Matérias-primas -->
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
                  <th scope="col">Procedência</th>
                  <th scope="col">Fornecedor</th>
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
                  <td data-rotulo="Lote de origem" class="numero">{{ mp.lote_mp }}</td>
                  <td data-rotulo="Procedência">{{ mp.procedencia }}</td>
                  <td data-rotulo="Fornecedor">{{ mp.fornecedor?.nome ?? '—' }}</td>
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

      <!-- ========================================================= Custos -->
      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Custos atribuídos ao lote</h2>

          <p v-if="!lote.custos?.length" class="texto-secundario">
            Nenhum custo foi atribuído a este lote. O custo total é apenas o da matéria-prima apurada.
          </p>

          <div v-else class="tabela-area">
            <table class="tabela">
              <thead>
                <tr>
                  <th scope="col">Tipo</th>
                  <th scope="col">Descrição</th>
                  <th scope="col" class="direita">Valor</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="custo in lote.custos" :key="custo.id">
                  <td data-rotulo="Tipo">{{ custo.tipo_rotulo }}</td>
                  <td data-rotulo="Descrição">{{ custo.descricao }}</td>
                  <td data-rotulo="Valor" class="direita numero">
                    {{ formatarMoeda(custo.valor) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- ================================================= Ficha do lote -->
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

.cabecalho h1 {
  font-size: 1.6rem;
  letter-spacing: 0.02em;
}

.cabecalho__acoes {
  display: flex;
  gap: 0.6rem;
}

.cabecalho__acoes .botao {
  text-decoration: none;
}

.voltar {
  font-size: 0.875rem;
  font-weight: 600;
  text-decoration: none;
}

.voltar:hover {
  text-decoration: underline;
}

.cartoes {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
  gap: 1rem;
}

.metrica {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  padding: 1rem;
  background: var(--cinza-50);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
}

.metrica__rotulo {
  font-size: 0.8125rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--cinza-500);
}

.metrica__valor {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--verde-900);
}

.metrica__nota {
  font-size: 0.75rem;
  color: var(--cinza-500);
}

.tabela-area {
  overflow-x: auto;
}

.tabela {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.9375rem;
}

.tabela th {
  padding: 0.6rem 0.75rem;
  text-align: left;
  font-size: 0.8125rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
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

.etiqueta {
  display: inline-block;
  margin-left: 0.4rem;
  padding: 0.1rem 0.5rem;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 700;
  background: var(--verde-100);
  color: var(--verde-900);
}

.ficha {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1rem;
}

.ficha dt {
  font-size: 0.8125rem;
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
    font-size: 0.8125rem;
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
