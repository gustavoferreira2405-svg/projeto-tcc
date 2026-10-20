<script setup>
import { computed, onMounted, ref } from 'vue'

import { contaApi, empresaApi } from '@/api/conta'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CamposEmpresa from '@/components/conta/CamposEmpresa.vue'
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'
import { useAlteracoesPendentes } from '@/composables/useAlteracoesPendentes'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const CAMPOS = [
  'razao_social', 'nome_fantasia', 'cnpj', 'inscricao_estadual', 'registro_orgao', 'registro_numero',
  'cep', 'logradouro', 'numero', 'complemento', 'bairro', 'municipio', 'uf',
  'telefone', 'email', 'responsavel_tecnico', 'responsavel_registro',
]

const podeEditar = computed(() => auth.pode('configuracoes.editar'))

const dados = ref(null)
const form = ref(null)
const opcoes = ref({ ufs: [], orgaos_de_registro: [] })
const erros = ref({})
const erroGeral = ref('')
const aviso = ref('')
const carregando = ref(true)
const salvando = ref(false)

const { marcarComoSalvo } = useAlteracoesPendentes(() => form.value)

function paraFormulario(empresa) {
  const saida = {}
  for (const campo of CAMPOS) saida[campo] = empresa[campo] ?? ''
  saida.cnpj = empresa.cnpj_formatado ?? empresa.cnpj ?? ''
  saida.cep = empresa.cep ? `${empresa.cep.slice(0, 5)}-${empresa.cep.slice(5)}` : ''
  return saida
}

async function carregar() {
  carregando.value = true
  try {
    const [empresa, opcoesDeCadastro] = await Promise.all([empresaApi.obter(), contaApi.opcoesDeCadastro()])
    dados.value = empresa
    form.value = paraFormulario(empresa)
    opcoes.value = opcoesDeCadastro
    marcarComoSalvo()
  } catch (erro) {
    erroGeral.value = mensagemDeErro(erro, 'Não foi possível carregar os dados da empresa.')
  } finally {
    carregando.value = false
  }
}

async function salvar() {
  salvando.value = true
  erros.value = {}
  erroGeral.value = ''
  aviso.value = ''

  try {
    const empresa = await empresaApi.atualizar(form.value)
    dados.value = empresa
    form.value = paraFormulario(empresa)
    marcarComoSalvo()
    auth.atualizarEmpresa(empresa)
    aviso.value = 'Dados da empresa salvos. Os próximos documentos de rastreabilidade já saem com eles.'
  } catch (erro) {
    erros.value = errosDeValidacao(erro)
    erroGeral.value = Object.keys(erros.value).length
      ? 'Revise os campos destacados.'
      : mensagemDeErro(erro, 'Não foi possível salvar.')
  } finally {
    salvando.value = false
  }
}

onMounted(carregar)
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Empresa</h1>
      <p class="texto-secundario">
        Esses dados identificam a agroindústria no cabeçalho dos documentos de rastreabilidade.
      </p>
    </header>

    <EstadoCarregando v-if="carregando" forma="pagina" rotulo="Carregando os dados da empresa…" />
    <p v-if="erroGeral && !form" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>

    <form v-if="form && podeEditar" class="cartao" novalidate @submit.prevent="salvar">
      <div class="cartao__corpo pilha pilha--md">
        <p v-if="aviso" class="alerta alerta--info" role="status">{{ aviso }}</p>
        <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>
        <CamposEmpresa v-model="form" :erros="erros" :opcoes="opcoes" />
        <div>
          <button class="botao botao--primario" type="submit" :disabled="salvando">
            {{ salvando ? 'Salvando…' : 'Salvar alterações' }}
          </button>
        </div>
      </div>
    </form>

    <div v-else-if="dados" class="cartao">
      <div class="cartao__corpo pilha pilha--sm">
        <p class="texto-secundario">Só o administrador da conta pode alterar estes dados.</p>
        <dl class="ficha">
          <div><dt>Razão social</dt><dd>{{ dados.razao_social }}</dd></div>
          <div><dt>Nome fantasia</dt><dd>{{ dados.nome_fantasia || '—' }}</dd></div>
          <div><dt>CNPJ</dt><dd class="numero">{{ dados.cnpj_formatado }}</dd></div>
          <div><dt>Inscrição estadual</dt><dd>{{ dados.inscricao_estadual || '—' }}</dd></div>
          <div><dt>Registro sanitário</dt><dd>{{ dados.registro_formatado || '—' }}</dd></div>
          <div class="ficha__inteira"><dt>Endereço</dt><dd>{{ dados.endereco_formatado }}</dd></div>
          <div><dt>Telefone</dt><dd>{{ dados.telefone || '—' }}</dd></div>
          <div><dt>E-mail</dt><dd>{{ dados.email || '—' }}</dd></div>
          <div class="ficha__inteira">
            <dt>Responsável técnico</dt>
            <dd>
              {{ dados.responsavel_tecnico || '—' }}
              <template v-if="dados.responsavel_registro">, {{ dados.responsavel_registro }}</template>
            </dd>
          </div>
        </dl>
      </div>
    </div>
  </section>
</template>

<style scoped>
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

@media (max-width: 640px) {
  .ficha {
    grid-template-columns: 1fr;
  }
}
</style>
