<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CampoSenha from '@/components/ui/CampoSenha.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import AcessoLayout from '@/layouts/AcessoLayout.vue'
import { podeAbrir } from '@/router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = ref({ email: String(route.query.email ?? ''), password: '' })
const erros = ref({})
const erroGeral = ref('')
const enviando = ref(false)

const motivos = {
  sessao: 'Sua sessão expirou. Entre de novo para continuar.',
  inatividade: 'Você saiu porque o sistema ficou um tempo sem uso. Entre de novo para continuar.',
}

const aviso = route.query.redefinida
  ? 'Senha redefinida. Entre com a nova senha.'
  : (motivos[route.query.motivo] ?? '')

async function entrar() {
  if (enviando.value) return

  enviando.value = true
  erros.value = {}
  erroGeral.value = ''

  try {
    await auth.entrar(form.value)
    const destino = route.query.destino
    router.push(destino && podeAbrir(destino) ? destino : { name: auth.telaInicial })
  } catch (erro) {
    erros.value = errosDeValidacao(erro)
    if (!Object.keys(erros.value).length) {
      erroGeral.value = mensagemDeErro(erro, 'Não foi possível entrar. Tente novamente.')
    }
  } finally {
    enviando.value = false
  }
}
</script>

<template>
  <AcessoLayout>
    <header class="acesso-cabecalho">
      <h1>Entrar</h1>
      <p class="texto-secundario">Use o e-mail e a senha da sua conta.</p>
    </header>

    <p v-if="aviso" class="alerta alerta--info" role="status">{{ aviso }}</p>
    <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>

    <form class="form-acesso" novalidate @submit.prevent="entrar">
      <CampoTexto
        v-model="form.email"
        rotulo="E-mail"
        tipo="email"
        autocomplete="username"
        inputmode="email"
        placeholder="voce@suaempresa.com.br"
        :erro="erros.email"
      />

      <div class="senha-com-link">
        <CampoSenha v-model="form.password" :erro="erros.password" />
        <RouterLink class="link-discreto" :to="{ name: 'esqueci-senha', query: { email: form.email || undefined } }">
          Esqueci minha senha
        </RouterLink>
      </div>

      <button class="botao botao--primario botao--bloco" type="submit" :disabled="enviando">
        <span v-if="enviando" class="girando" aria-hidden="true" />
        {{ enviando ? 'Entrando…' : 'Entrar' }}
      </button>
    </form>

    <p class="acesso-rodape">
      A agroindústria ainda não tem conta?
      <RouterLink :to="{ name: 'criar-conta' }">Criar conta</RouterLink>
    </p>
  </AcessoLayout>
</template>

<style scoped>
.senha-com-link {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.link-discreto {
  display: inline-flex;
  align-items: center;
  align-self: flex-end;
  min-height: 32px;
  margin-right: calc(var(--espaco-2) * -1);
  padding: 0 var(--espaco-2);
  border-radius: var(--raio-sm);
  font-size: var(--tipo-rotulo);
  font-weight: 600;
}

@media (max-width: 720px) {
  .link-discreto {
    min-height: var(--alvo);
  }
}

.alerta {
  margin-bottom: 1rem;
}
</style>
