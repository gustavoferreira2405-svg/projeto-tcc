import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import http, { guardarToken, lerToken, limparToken } from '@/api/http'

export const useAuthStore = defineStore('auth', () => {
  const usuario = ref(null)
  const token = ref(lerToken())
  const carregando = ref(false)

  const autenticado = computed(() => Boolean(token.value && usuario.value))
  const perfil = computed(() => usuario.value?.perfil ?? null)
  const gerenciaCadastros = computed(() => usuario.value?.permissoes?.gerencia_cadastros ?? false)
  const gerenciaUsuarios = computed(() => usuario.value?.permissoes?.gerencia_usuarios ?? false)

  async function entrar(credenciais) {
    const { data } = await http.post('/auth/login', credenciais)
    token.value = data.token
    usuario.value = data.usuario
    guardarToken(data.token)
    return data.usuario
  }

  async function sair() {
    try {
      await http.post('/auth/logout')
    } catch {
      // Token já expirado ou API fora do ar: encerrar localmente é suficiente.
    } finally {
      encerrarSessaoLocal()
    }
  }

  function encerrarSessaoLocal() {
    usuario.value = null
    token.value = null
    limparToken()
  }

  /**
   * Revalida o token guardado no navegador. Chamado uma vez na inicialização
   * da SPA para que um F5 não derrube o usuário para a tela de login.
   */
  async function restaurarSessao() {
    if (!token.value) return null

    carregando.value = true
    try {
      const { data } = await http.get('/auth/me')
      usuario.value = data.data
      return usuario.value
    } catch {
      encerrarSessaoLocal()
      return null
    } finally {
      carregando.value = false
    }
  }

  return {
    usuario,
    token,
    carregando,
    autenticado,
    perfil,
    gerenciaCadastros,
    gerenciaUsuarios,
    entrar,
    sair,
    encerrarSessaoLocal,
    restaurarSessao,
  }
})
