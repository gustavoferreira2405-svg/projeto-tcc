<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = ref({ email: '', password: '' })
const erros = ref({})
const erroGeral = ref('')
const enviando = ref(false)

async function entrar() {
  enviando.value = true
  erros.value = {}
  erroGeral.value = ''

  try {
    await auth.entrar(form.value)
    router.push(route.query.destino || { name: 'painel' })
  } catch (erro) {
    erros.value = errosDeValidacao(erro)
    // O 422 do login já traz a mensagem no campo e-mail; evita repetir.
    if (!Object.keys(erros.value).length) {
      erroGeral.value = mensagemDeErro(erro, 'Não foi possível entrar. Tente novamente.')
    }
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <div class="login">
    <div class="login__cartao cartao">
      <div class="cartao__corpo pilha pilha--md">
        <header class="login__cabecalho">
          <h1>Gestão da Produção</h1>
          <p class="texto-secundario">
            Controle de lotes, rastreabilidade e custos da agroindústria.
          </p>
        </header>

        <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>

        <form class="pilha pilha--sm" novalidate @submit.prevent="entrar">
          <div class="campo">
            <label class="campo__rotulo" for="email">E-mail</label>
            <input
              id="email"
              v-model="form.email"
              class="campo__entrada"
              type="email"
              autocomplete="username"
              inputmode="email"
              required
              :aria-invalid="Boolean(erros.email)"
              :aria-describedby="erros.email ? 'erro-email' : undefined"
            />
            <span v-if="erros.email" id="erro-email" class="campo__erro" role="alert">
              {{ erros.email }}
            </span>
          </div>

          <div class="campo">
            <label class="campo__rotulo" for="senha">Senha</label>
            <input
              id="senha"
              v-model="form.password"
              class="campo__entrada"
              type="password"
              autocomplete="current-password"
              required
              :aria-invalid="Boolean(erros.password)"
              :aria-describedby="erros.password ? 'erro-senha' : undefined"
            />
            <span v-if="erros.password" id="erro-senha" class="campo__erro" role="alert">
              {{ erros.password }}
            </span>
          </div>

          <button class="botao botao--primario botao--bloco" type="submit" :disabled="enviando">
            {{ enviando ? 'Entrando…' : 'Entrar' }}
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<style scoped>
.login {
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 1.5rem;
  background: linear-gradient(160deg, var(--verde-900) 0%, var(--verde-700) 100%);
}

.login__cartao {
  width: 100%;
  max-width: 400px;
  box-shadow: var(--sombra-md);
}

.login__cabecalho h1 {
  font-size: 1.35rem;
  color: var(--verde-900);
}

.login__cabecalho p {
  margin-top: 0.35rem;
}
</style>
