<script setup>
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { contaApi } from '@/api/conta'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CampoSenha from '@/components/ui/CampoSenha.vue'
import AcessoLayout from '@/layouts/AcessoLayout.vue'

const route = useRoute()
const router = useRouter()

const token = String(route.query.token ?? '')
const email = String(route.query.email ?? '')
const linkIncompleto = computed(() => !token || !email)

const form = ref({ password: '', password_confirmation: '' })
const erros = ref({})
const erroGeral = ref('')
const enviando = ref(false)

async function redefinir() {
  enviando.value = true
  erros.value = {}
  erroGeral.value = ''

  try {
    await contaApi.redefinirSenha({ token, email, ...form.value })
    router.push({ name: 'login', query: { email, redefinida: 1 } })
  } catch (falha) {
    erros.value = errosDeValidacao(falha)
    if (erros.value.token) {
      erroGeral.value = erros.value.token
    } else if (!Object.keys(erros.value).length) {
      erroGeral.value = mensagemDeErro(falha, 'Não foi possível redefinir a senha agora.')
    }
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <AcessoLayout>
    <header class="acesso-cabecalho">
      <h1>Criar uma nova senha</h1>
      <p v-if="!linkIncompleto" class="texto-secundario">
        Para a conta <strong>{{ email }}</strong>.
      </p>
    </header>

    <div v-if="linkIncompleto" class="alerta alerta--erro" role="alert">
      Este link está incompleto. Abra de novo o link recebido por e-mail ou
      <RouterLink :to="{ name: 'esqueci-senha' }">peça um novo</RouterLink>.
    </div>

    <form v-else class="form-acesso" novalidate @submit.prevent="redefinir">
      <div v-if="erroGeral" class="alerta alerta--erro" role="alert">
        {{ erroGeral }}
        <RouterLink v-if="erros.token" :to="{ name: 'esqueci-senha', query: { email } }">Pedir um novo link</RouterLink>
      </div>

      <CampoSenha
        v-model="form.password"
        rotulo="Nova senha"
        autocomplete="new-password"
        mostrar-requisitos
        :erro="erros.password"
      />
      <CampoSenha
        v-model="form.password_confirmation"
        rotulo="Confirme a nova senha"
        autocomplete="new-password"
        :erro="erros.password_confirmation"
      />
      <button class="botao botao--primario botao--bloco" type="submit" :disabled="enviando">
        <span v-if="enviando" class="girando" aria-hidden="true" />
        {{ enviando ? 'Salvando…' : 'Salvar nova senha' }}
      </button>
    </form>

    <p class="acesso-rodape">
      <RouterLink :to="{ name: 'login' }">Voltar para o login</RouterLink>
    </p>
  </AcessoLayout>
</template>
