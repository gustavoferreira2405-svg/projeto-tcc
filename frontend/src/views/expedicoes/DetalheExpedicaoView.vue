<script setup>
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { expedicoesApi } from '@/api/expedicoes'
import { mensagemDeErro } from '@/api/http'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'
import { useAvisosStore } from '@/stores/avisos'
import { useAuthStore } from '@/stores/auth'

const props = defineProps({
  id: { type: [String, Number], required: true },
})

const auth = useAuthStore()
const router = useRouter()

const expedicao = ref(null)
const erro = ref('')
const confirmarExclusao = ref(false)
const excluindo = ref(false)
const erroExclusao = ref('')

async function carregar() {
  erro.value = ''
  try {
    expedicao.value = await expedicoesApi.obter(props.id)
  } catch (e) {
    erro.value = mensagemDeErro(e, 'Não foi possível carregar a expedição.')
  }
}

async function excluir() {
  excluindo.value = true
  erroExclusao.value = ''
  try {
    await expedicoesApi.excluir(props.id)
    useAvisosStore().avisar('Expedição excluída. As quantidades voltaram ao saldo dos lotes.')
    router.push({ name: 'expedicoes' })
  } catch (e) {
    erroExclusao.value = mensagemDeErro(e, 'Não foi possível excluir.')
  } finally {
    excluindo.value = false
  }
}

onMounted(carregar)
</script>

<template>
  <section class="pilha pilha--md">
    <RouterLink class="voltar" :to="{ name: 'expedicoes' }">← Expedições</RouterLink>

    <h1 v-if="!expedicao || erro" class="apenas-leitor">Expedição</h1>
    <div v-if="erro" class="alerta alerta--erro falha" role="alert">
      <p>{{ erro }}</p>
      <button class="botao botao--secundario" type="button" @click="carregar">Tentar de novo</button>
    </div>
    <EstadoCarregando v-else-if="!expedicao" forma="pagina" rotulo="Carregando a expedição…" />

    <template v-else>
      <header class="cabecalho">
        <div class="pilha">
          <h1>{{ expedicao.documento_fiscal || `Expedição ${expedicao.id}` }}</h1>
          <p class="texto-secundario">
            Para {{ expedicao.cliente?.nome }} em {{ formatarData(expedicao.data_expedicao) }}
          </p>
        </div>
        <div class="cabecalho__acoes">
          <RouterLink
            v-if="auth.gerenciaCadastros"
            class="botao botao--secundario"
            :to="{ name: 'expedicoes.editar', params: { id: expedicao.id } }"
          >
            Editar
          </RouterLink>
          <button
            v-if="auth.perfil === 'admin'"
            class="botao botao--perigo"
            type="button"
            @click="confirmarExclusao = true"
          >
            Excluir
          </button>
        </div>
      </header>

      <div class="cartao">
        <div class="cartao__corpo">
          <dl class="ficha">
            <div>
              <dt>Cliente</dt>
              <dd>
                {{ expedicao.cliente?.nome }}
                <RouterLink
                  class="ficha__link"
                  :to="{ name: 'rastreabilidade', query: { modo: 'cliente', cliente_id: expedicao.cliente_id } }"
                >
                  Todos os lotes deste cliente
                </RouterLink>
              </dd>
            </div>
            <div>
              <dt>CNPJ / CPF</dt>
              <dd class="numero">{{ expedicao.cliente?.documento || '—' }}</dd>
            </div>
            <div>
              <dt>Município</dt>
              <dd>{{ expedicao.cliente?.localidade || '—' }}</dd>
            </div>
            <div>
              <dt>Registrado por</dt>
              <dd>{{ expedicao.registrado_por?.nome }}</dd>
            </div>
            <div v-if="expedicao.observacoes" class="ficha__inteira">
              <dt>Observações</dt>
              <dd>{{ expedicao.observacoes }}</dd>
            </div>
          </dl>
        </div>
      </div>

      <div class="cartao">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Lotes nesta expedição</h2>
          <div class="tabela-area">
            <table class="tabela">
              <thead>
                <tr>
                  <th scope="col">Lote</th>
                  <th scope="col">Produto</th>
                  <th scope="col">Fabricação</th>
                  <th scope="col">Validade</th>
                  <th scope="col" class="direita">Quantidade</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in expedicao.itens" :key="item.id">
                  <td data-rotulo="Lote">
                    <EtiquetaLote :codigo="item.lote?.codigo_lote ?? ''" :lote-id="item.lote_id" />
                  </td>
                  <td data-rotulo="Produto">{{ item.lote?.produto }}</td>
                  <td data-rotulo="Fabricação" class="numero">{{ formatarData(item.lote?.data_fabricacao) }}</td>
                  <td data-rotulo="Validade" class="numero">{{ formatarData(item.lote?.data_validade) }}</td>
                  <td data-rotulo="Quantidade" class="direita numero">
                    {{ formatarQuantidade(item.quantidade, item.lote?.unidade_medida) }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </template>

    <ModalDialogo
      :aberto="confirmarExclusao"
      titulo="Excluir expedição"
      largura-maxima="440px"
      @fechar="confirmarExclusao = false"
    >
      <div class="pilha pilha--sm">
        <p v-if="erroExclusao" class="alerta alerta--erro" role="alert">{{ erroExclusao }}</p>
        <p>
          Excluir <strong>{{ expedicao?.documento_fiscal || 'esta expedição' }}</strong>? As quantidades
          voltam ao saldo dos lotes, e o cliente deixa de aparecer como destino deles.
        </p>
        <p class="texto-secundario">O registro fica guardado na auditoria.</p>
      </div>
      <template #acoes>
        <button class="botao botao--secundario" type="button" @click="confirmarExclusao = false">Cancelar</button>
        <button class="botao botao--perigo" type="button" :disabled="excluindo" @click="excluir">
          {{ excluindo ? 'Excluindo…' : 'Excluir' }}
        </button>
      </template>
    </ModalDialogo>
  </section>
</template>

<style scoped>
.voltar {
  font-size: var(--tipo-compacto);
  font-weight: 600;
}

.cabecalho {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.cabecalho__acoes {
  display: flex;
  gap: 0.5rem;
}

.ficha {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1rem 1.5rem;
  margin: 0;
}

.ficha div {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.ficha__inteira {
  grid-column: 1 / -1;
}

.ficha dt {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.ficha dd {
  margin: 0;
}

.ficha__link {
  display: block;
  margin-top: 0.2rem;
  font-size: var(--tipo-rotulo);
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
  padding: 0.5rem 0.85rem 0.7rem;
  text-align: left;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--borda);
}

.tabela td {
  padding: 0.85rem;
  border-bottom: 1px solid var(--cinza-100);
}

.tabela tr:last-child td {
  border-bottom: none;
}

.direita {
  text-align: right;
}

@media (max-width: 640px) {
  .ficha {
    grid-template-columns: 1fr;
  }
}
</style>
