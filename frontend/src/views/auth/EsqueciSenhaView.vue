<script setup>
import { ref } from 'vue'
import { useRoute } from 'vue-router'

import { contaApi } from '@/api/conta'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import AcessoLayout from '@/layouts/AcessoLayout.vue'

const route = useRoute()

const email = ref(String(route.query.email ?? ''))
const erro = ref('')
const erroGeral = ref('')
const confirmacao = ref('')
const enviando = ref(false)

const ambienteLocal = import.meta.env.DEV

async function enviar() {
  enviando.value = true
  erro.value = ''
  erroGeral.value = ''

  try {
    const resposta = await contaApi.esqueciSenha(email.value)
    confirmacao.value = resposta.mensagem
  } catch (falha) {
    const erros = errosDeValidacao(falha)
    erro.value = erros.email ?? ''
    if (!erro.value) erroGeral.value = mensagemDeErro(falha, 'Não foi possível enviar agora. Tente de novo.')
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <AcessoLayout>
    <header class="acesso-cabecalho">
      <h1>Esqueci minha senha</h1>
      <p class="texto-secundario">
        Informe o e-mail da sua conta. Enviaremos um link para você criar uma senha nova.
      </p>
    </header>

    <div v-if="confirmacao" class="confirmacao" role="status">
      <p class="confirmacao__titulo">Verifique seu e-mail</p>
      <p>{{ confirmacao }}</p>
      <p class="texto-secundario">O link vale por 60 minutos. Confira também a caixa de spam.</p>
      <p v-if="ambienteLocal" class="confirmacao__local">
        Ambiente local: o e-mail não sai pela internet. A mensagem com o link fica gravada em
        <code>backend/storage/logs/laravel.log</code>.
      </p>
    </div>

    <form v-else class="form-acesso" novalidate @submit.prevent="enviar">
      <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>
      <CampoTexto
        v-model="email"
        rotulo="E-mail"
        tipo="email"
        inputmode="email"
        autocomplete="email"
        :erro="erro"
      />
      <button class="botao botao--primario botao--bloco" type="submit" :disabled="enviando">
        <span v-if="enviando" class="girando" aria-hidden="true" />
        {{ enviando ? 'Enviando…' : 'Enviar link' }}
      </button>
    </form>

    <p class="acesso-rodape">
      Lembrou?
      <RouterLink :to="{ name: 'login' }">Voltar para o login</RouterLink>
    </p>
  </AcessoLayout>
</template>

<style scoped>
.confirmacao {
  display: flex;
  flex-direction: column;
  gap: 0.6rem;
  padding: 1.25rem;
  border-radius: var(--raio);
  background: var(--verde-100);
  border: 1px solid var(--verde-200);
}

.confirmacao__titulo {
  font-weight: 700;
  color: var(--verde-900);
}

.confirmacao__local {
  padding-top: 0.6rem;
  border-top: 1px solid var(--verde-200);
  font-size: var(--tipo-rotulo);
  color: var(--cinza-700);
}

.confirmacao__local code {
  font-size: var(--tipo-meta);
  overflow-wrap: anywhere;
}
</style>
