import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import http, { guardarToken, lerToken, limparToken } from '@/api/http'
import { useAlertasStore } from '@/stores/alertas'

export const useAuthStore = defineStore('auth', () => {
  const usuario = ref(null)
  const token = ref(lerToken())
  const carregando = ref(false)

  const autenticado = computed(() => Boolean(token.value && usuario.value))
  const perfil = computed(() => usuario.value?.perfil ?? null)
  const empresa = computed(() => usuario.value?.empresa ?? null)
  const gerenciaCadastros = computed(() => usuario.value?.permissoes?.gerencia_cadastros ?? false)
  const gerenciaUsuarios = computed(() => usuario.value?.permissoes?.gerencia_usuarios ?? false)

  async function entrar(credenciais) {
    const { data } = await http.post('/auth/login', credenciais)
    token.value = data.token
    usuario.value = data.usuario
    guardarToken(data.token)
    return data.usuario
  }

  async function registrar(dados) {
    const { data } = await http.post('/auth/registrar', dados)
    token.value = data.token
    usuario.value = data.usuario
    guardarToken(data.token)
    return data.usuario
  }

  function atualizarUsuario(dados) {
    usuario.value = { ...usuario.value, ...dados }
  }

  function atualizarEmpresa(dados) {
    if (!usuario.value) return
    usuario.value = { ...usuario.value, empresa: dados }
  }

  async function sair() {
    try {
      await http.post('/auth/logout')
    } catch {
    } finally {
      encerrarSessaoLocal()
    }
  }

  function encerrarSessaoLocal() {
    usuario.value = null
    token.value = null
    limparToken()
    useAlertasStore().limpar()
  }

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
    empresa,
    gerenciaCadastros,
    gerenciaUsuarios,
    entrar,
    registrar,
    atualizarUsuario,
    atualizarEmpresa,
    sair,
    encerrarSessaoLocal,
    restaurarSessao,
  }
})
