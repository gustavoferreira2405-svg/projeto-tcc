<script setup>
import { ref } from 'vue'

import { contaApi } from '@/api/conta'
import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import CampoSenha from '@/components/ui/CampoSenha.vue'
import CampoTexto from '@/components/ui/CampoTexto.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const perfil = ref({ nome: auth.usuario?.nome ?? '', email: auth.usuario?.email ?? '' })
const errosPerfil = ref({})
const avisoPerfil = ref('')
const salvandoPerfil = ref(false)

const senha = ref({ senha_atual: '', password: '', password_confirmation: '' })
const errosSenha = ref({})
const avisoSenha = ref('')
const salvandoSenha = ref(false)

async function salvarPerfil() {
  salvandoPerfil.value = true
  errosPerfil.value = {}
  avisoPerfil.value = ''

  try {
    const atualizado = await contaApi.atualizarPerfil(perfil.value)
    auth.atualizarUsuario(atualizado)
    perfil.value = { nome: atualizado.nome, email: atualizado.email }
    avisoPerfil.value = 'Dados atualizados.'
  } catch (erro) {
    errosPerfil.value = errosDeValidacao(erro)
    if (!Object.keys(errosPerfil.value).length) {
      errosPerfil.value = { geral: mensagemDeErro(erro, 'Não foi possível salvar.') }
    }
  } finally {
    salvandoPerfil.value = false
  }
}

async function alterarSenha() {
  salvandoSenha.value = true
  errosSenha.value = {}
  avisoSenha.value = ''

  try {
    const resposta = await contaApi.alterarSenha(senha.value)
    senha.value = { senha_atual: '', password: '', password_confirmation: '' }
    avisoSenha.value = resposta.mensagem
  } catch (erro) {
    errosSenha.value = errosDeValidacao(erro)
    if (!Object.keys(errosSenha.value).length) {
      errosSenha.value = { geral: mensagemDeErro(erro, 'Não foi possível alterar a senha.') }
    }
  } finally {
    salvandoSenha.value = false
  }
}
</script>

<template>
  <section class="pilha pilha--md">
    <header class="pilha">
      <h1>Minha conta</h1>
      <p class="texto-secundario">
        {{ auth.usuario?.perfil_rotulo }} em {{ auth.empresa?.nome_exibicao }}.
      </p>
    </header>

    <div class="colunas">
      <form class="cartao" novalidate @submit.prevent="salvarPerfil">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Seus dados</h2>
          <p v-if="avisoPerfil" class="alerta alerta--info" role="status">{{ avisoPerfil }}</p>
          <p v-if="errosPerfil.geral" class="alerta alerta--erro" role="alert">{{ errosPerfil.geral }}</p>
          <CampoTexto
            v-model="perfil.nome"
            rotulo="Nome"
            autocomplete="name"
            :limite-caracteres="150"
            :erro="errosPerfil.nome"
          />
          <CampoTexto
            v-model="perfil.email"
            rotulo="E-mail de acesso"
            tipo="email"
            inputmode="email"
            autocomplete="email"
            :erro="errosPerfil.email"
          />
          <div>
            <button class="botao botao--primario" type="submit" :disabled="salvandoPerfil">
              {{ salvandoPerfil ? 'Salvando…' : 'Salvar dados' }}
            </button>
          </div>
        </div>
      </form>

      <form class="cartao" novalidate @submit.prevent="alterarSenha">
        <div class="cartao__corpo pilha pilha--sm">
          <h2>Senha</h2>
          <p class="texto-secundario">
            Ao trocar a senha, as outras sessões abertas com a senha antiga são encerradas.
          </p>
          <p v-if="avisoSenha" class="alerta alerta--info" role="status">{{ avisoSenha }}</p>
          <p v-if="errosSenha.geral" class="alerta alerta--erro" role="alert">{{ errosSenha.geral }}</p>
          <CampoSenha
            v-model="senha.senha_atual"
            rotulo="Senha atual"
            autocomplete="current-password"
            :erro="errosSenha.senha_atual"
          />
          <CampoSenha
            v-model="senha.password"
            rotulo="Nova senha"
            autocomplete="new-password"
            mostrar-requisitos
            :erro="errosSenha.password"
          />
          <CampoSenha
            v-model="senha.password_confirmation"
            rotulo="Confirme a nova senha"
            autocomplete="new-password"
            :erro="errosSenha.password_confirmation"
          />
          <div>
            <button class="botao botao--primario" type="submit" :disabled="salvandoSenha">
              {{ salvandoSenha ? 'Alterando…' : 'Alterar senha' }}
            </button>
          </div>
        </div>
      </form>
    </div>
  </section>
</template>

<style scoped>
.colunas {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 1.25rem;
  align-items: start;
}

@media (max-width: 900px) {
  .colunas {
    grid-template-columns: 1fr;
  }
}
</style>
