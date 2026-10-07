<script setup>
import { computed, nextTick, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import { contaApi } from '@/api/conta'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CamposEmpresa from '@/components/conta/CamposEmpresa.vue'
import CampoSenha from '@/components/ui/CampoSenha.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import { cnpjValido } from '@/composables/useMascara'
import AcessoLayout from '@/layouts/AcessoLayout.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

const CAMPOS_IDENTIFICACAO = ['razao_social', 'nome_fantasia', 'cnpj', 'inscricao_estadual', 'registro_orgao', 'registro_numero']

const passos = [
  { titulo: 'Empresa', descricao: 'Quem é a agroindústria e onde ela é registrada.' },
  { titulo: 'Endereço e contato', descricao: 'Esses dados saem no cabeçalho dos documentos de rastreabilidade.' },
  { titulo: 'Seu acesso', descricao: 'Você será o administrador da conta e poderá convidar a equipe depois.' },
]

const passoAtual = ref(0)
const tituloDoPasso = ref(null)
const formulario = ref(null)

const opcoes = ref({ ufs: [], orgaos_de_registro: [], senha_minima: 8 })

const empresa = ref({
  razao_social: '',
  nome_fantasia: '',
  cnpj: '',
  inscricao_estadual: '',
  registro_orgao: '',
  registro_numero: '',
  cep: '',
  logradouro: '',
  numero: '',
  complemento: '',
  bairro: '',
  municipio: '',
  uf: '',
  telefone: '',
  email: '',
  responsavel_tecnico: '',
  responsavel_registro: '',
})

const usuario = ref({ nome: '', email: '', password: '', password_confirmation: '' })

const errosEmpresa = ref({})
const errosUsuario = ref({})
const erroGeral = ref('')
const enviando = ref(false)

const ultimoPasso = computed(() => passoAtual.value === passos.length - 1)

const resumoEmpresa = computed(() => {
  const e = empresa.value
  const local = [e.municipio, e.uf].filter(Boolean).join('/')
  return [e.nome_fantasia || e.razao_social, e.cnpj, local].filter(Boolean).join(' · ')
})

const emailValido = (valor) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor)

function validarPasso(indice) {
  const e = empresa.value
  const u = usuario.value
  const erros = {}

  if (indice === 0) {
    if (!e.razao_social.trim()) erros.razao_social = 'Informe a razão social.'
    if (!e.cnpj.trim()) erros.cnpj = 'Informe o CNPJ.'
    else if (!cnpjValido(e.cnpj)) erros.cnpj = 'O CNPJ informado não é válido. Confira os dígitos.'
    if (e.registro_orgao && !e.registro_numero.trim()) {
      erros.registro_numero = 'Informe o número do registro no órgão escolhido.'
    }
    errosEmpresa.value = erros
  }

  if (indice === 1) {
    if (e.cep.replace(/\D/g, '').length !== 8) erros.cep = 'Informe o CEP com 8 dígitos.'
    if (!e.logradouro.trim()) erros.logradouro = 'Informe o logradouro.'
    if (!e.numero.trim()) erros.numero = 'Informe o número.'
    if (!e.bairro.trim()) erros.bairro = 'Informe o bairro.'
    if (!e.municipio.trim()) erros.municipio = 'Informe o município.'
    if (!e.uf) erros.uf = 'Escolha a UF.'
    if (e.email && !emailValido(e.email)) erros.email = 'Informe um e-mail válido.'
    errosEmpresa.value = erros
  }

  if (indice === 2) {
    if (!u.nome.trim()) erros.nome = 'Informe seu nome.'
    if (!emailValido(u.email)) erros.email = 'Informe um e-mail válido.'
    if (u.password.length < opcoes.value.senha_minima || !/[A-Za-zÀ-ÿ]/.test(u.password) || !/\d/.test(u.password)) {
      erros.password = `A senha precisa de pelo menos ${opcoes.value.senha_minima} caracteres, com letras e números.`
    }
    if (u.password_confirmation !== u.password) erros.password_confirmation = 'A confirmação não confere com a senha.'
    errosUsuario.value = erros
  }

  return Object.keys(erros).length === 0
}

async function focarPrimeiroErro() {
  await nextTick()
  formulario.value?.querySelector('[aria-invalid="true"]')?.focus()
}

async function irPara(indice) {
  passoAtual.value = indice
  erroGeral.value = ''
  await nextTick()
  tituloDoPasso.value?.focus()
}

function voltar() {
  if (passoAtual.value > 0) irPara(passoAtual.value - 1)
}

async function avancar() {
  if (!validarPasso(passoAtual.value)) {
    focarPrimeiroErro()
    return
  }

  if (!ultimoPasso.value) {
    irPara(passoAtual.value + 1)
    return
  }

  await criarConta()
}

async function criarConta() {
  enviando.value = true
  erroGeral.value = ''

  try {
    await auth.registrar({ empresa: empresa.value, usuario: usuario.value })
    router.push({ name: 'painel', query: { bemvindo: 1 } })
  } catch (erro) {
    const erros = errosDeValidacao(erro)

    if (!Object.keys(erros).length) {
      erroGeral.value = mensagemDeErro(erro, 'Não foi possível criar a conta. Tente novamente.')
      return
    }

    const daEmpresa = {}
    const doUsuario = {}
    for (const [chave, mensagem] of Object.entries(erros)) {
      const [grupo, campo] = chave.split('.')
      if (grupo === 'empresa') daEmpresa[campo] = mensagem
      if (grupo === 'usuario') doUsuario[campo] = mensagem
    }

    errosEmpresa.value = daEmpresa
    errosUsuario.value = doUsuario

    const camposComErro = Object.keys(daEmpresa)
    const passoComErro = camposComErro.some((c) => CAMPOS_IDENTIFICACAO.includes(c))
      ? 0
      : camposComErro.length
        ? 1
        : 2

    if (passoComErro !== passoAtual.value) await irPara(passoComErro)
    erroGeral.value = 'Revise os campos destacados.'
    focarPrimeiroErro()
  } finally {
    enviando.value = false
  }
}

onMounted(async () => {
  try {
    opcoes.value = await contaApi.opcoesDeCadastro()
  } catch (erro) {
    erroGeral.value = mensagemDeErro(erro, 'Não foi possível carregar as opções do cadastro.')
  }
})
</script>

<template>
  <AcessoLayout largo>
    <header class="acesso-cabecalho">
      <h1>Criar conta da agroindústria</h1>
      <p class="texto-secundario">Leva uns três minutos. Os dados podem ser alterados depois.</p>
    </header>

    <ol class="etapas" aria-label="Etapas do cadastro">
      <li
        v-for="(passo, indice) in passos"
        :key="passo.titulo"
        class="etapas__item"
        :class="{
          'etapas__item--atual': indice === passoAtual,
          'etapas__item--feita': indice < passoAtual,
        }"
        :aria-current="indice === passoAtual ? 'step' : undefined"
      >
        <button
          v-if="indice < passoAtual"
          class="etapas__botao"
          type="button"
          @click="irPara(indice)"
        >
          <span class="etapas__numero" aria-hidden="true">✓</span>
          <span>{{ passo.titulo }}</span>
          <span class="apenas-leitor">(concluída, voltar a esta etapa)</span>
        </button>
        <span v-else class="etapas__botao">
          <span class="etapas__numero" aria-hidden="true">{{ indice + 1 }}</span>
          <span>{{ passo.titulo }}</span>
        </span>
      </li>
    </ol>

    <form ref="formulario" class="form-acesso" novalidate @submit.prevent="avancar">
      <div class="passo__topo">
        <h2 ref="tituloDoPasso" class="passo__titulo" tabindex="-1">
          <span class="apenas-leitor">Etapa {{ passoAtual + 1 }} de {{ passos.length }}:</span>
          {{ passos[passoAtual].titulo }}
        </h2>
        <p class="texto-secundario">{{ passos[passoAtual].descricao }}</p>
      </div>

      <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>

      <CamposEmpresa
        v-if="passoAtual === 0"
        v-model="empresa"
        grupo="identificacao"
        :erros="errosEmpresa"
        :opcoes="opcoes"
      />

      <CamposEmpresa
        v-else-if="passoAtual === 1"
        v-model="empresa"
        grupo="endereco"
        :erros="errosEmpresa"
        :opcoes="opcoes"
      />

      <template v-else>
        <div class="resumo-empresa">
          <span class="resumo-empresa__rotulo">Empresa</span>
          <span class="resumo-empresa__texto">{{ resumoEmpresa }}</span>
          <button class="botao-link" type="button" @click="irPara(0)">Alterar</button>
        </div>

        <CampoTexto
          v-model="usuario.nome"
          rotulo="Seu nome"
          obrigatorio
          autocomplete="name"
          :limite-caracteres="150"
          :erro="errosUsuario.nome"
        />
        <CampoTexto
          v-model="usuario.email"
          rotulo="E-mail de acesso"
          tipo="email"
          obrigatorio
          inputmode="email"
          autocomplete="email"
          ajuda="É com ele que você vai entrar no sistema."
          :erro="errosUsuario.email"
        />
        <CampoSenha
          v-model="usuario.password"
          rotulo="Senha"
          obrigatorio
          autocomplete="new-password"
          mostrar-requisitos
          :minimo="opcoes.senha_minima"
          :erro="errosUsuario.password"
        />
        <CampoSenha
          v-model="usuario.password_confirmation"
          rotulo="Confirme a senha"
          obrigatorio
          autocomplete="new-password"
          :erro="errosUsuario.password_confirmation"
        />
      </template>

      <div class="acoes">
        <button v-if="passoAtual > 0" class="botao botao--secundario" type="button" @click="voltar">
          Voltar
        </button>
        <button class="botao botao--primario acoes__principal" type="submit" :disabled="enviando">
          <span v-if="enviando" class="girando" aria-hidden="true" />
          <template v-if="enviando">Criando a conta…</template>
          <template v-else-if="ultimoPasso">Criar conta</template>
          <template v-else>Continuar</template>
        </button>
      </div>
    </form>

    <p class="acesso-rodape">
      Já tem conta?
      <RouterLink :to="{ name: 'login' }">Entrar</RouterLink>
    </p>
  </AcessoLayout>
</template>

<style scoped>
.etapas {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.5rem;
  margin: 0 0 2rem;
  padding: 0;
  list-style: none;
}

.etapas__item {
  border-top: 3px solid var(--cinza-100);
  padding-top: 0.6rem;
}

.etapas__item--atual {
  border-top-color: var(--verde-700);
}

.etapas__item--feita {
  border-top-color: var(--verde-500);
}

.etapas__botao {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0;
  border: 0;
  background: none;
  font: inherit;
  font-size: var(--tipo-rotulo);
  font-weight: 600;
  color: var(--cinza-500);
  text-align: left;
}

button.etapas__botao {
  cursor: pointer;
  color: var(--verde-700);
}

button.etapas__botao:hover span:last-of-type {
  text-decoration: underline;
}

.etapas__item--atual .etapas__botao {
  color: var(--cinza-900);
}

.etapas__numero {
  display: inline-grid;
  place-items: center;
  width: 1.5rem;
  height: 1.5rem;
  flex-shrink: 0;
  border-radius: 50%;
  background: var(--cinza-100);
  font-size: var(--tipo-mini);
}

.etapas__item--atual .etapas__numero {
  background: var(--verde-700);
  color: var(--branco);
}

.etapas__item--feita .etapas__numero {
  background: var(--verde-100);
  color: var(--verde-700);
}

.passo__topo {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.passo__titulo {
  font-size: var(--tipo-secao);
}

.passo__titulo:focus {
  outline: none;
}

.resumo-empresa {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0.25rem 0.75rem;
  padding: 0.85rem 1rem;
  border-radius: var(--raio);
  background: var(--cinza-50);
  border: 1px solid var(--borda);
}

.resumo-empresa__rotulo {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.resumo-empresa__texto {
  flex: 1;
  font-weight: 600;
}

.acoes {
  display: flex;
  gap: 0.75rem;
  margin-top: 0.5rem;
}

.acoes__principal {
  flex: 1;
}

@media (max-width: 520px) {
  .etapas__botao span:last-of-type:not(.apenas-leitor) {
    font-size: var(--tipo-meta);
  }
}
</style>
