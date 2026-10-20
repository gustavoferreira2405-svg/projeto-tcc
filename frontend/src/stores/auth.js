import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import http, { guardarToken, lerToken, limparToken } from '@/api/http'
import { useAlertasStore } from '@/stores/alertas'

export const useAuthStore = defineStore('auth', () => {
  const usuario = ref(null)
  const token = ref(lerToken())
  const carregando = ref(false)
  const inatividadeMinutos = ref(0)

  const autenticado = computed(() => Boolean(token.value && usuario.value))
  const nivel = computed(() => usuario.value?.nivel ?? null)
  const nivelRotulo = computed(() => usuario.value?.nivel_rotulo ?? '')
  const permissoes = computed(() => new Set(usuario.value?.permissoes ?? []))
  const telaInicial = computed(() => usuario.value?.tela_inicial ?? 'inicio')
  const empresa = computed(() => usuario.value?.empresa ?? null)

  function pode(permissao) {
    return permissoes.value.has(permissao)
  }

  function guardarSessao(dados) {
    if (dados?.inatividade_minutos !== undefined) {
      inatividadeMinutos.value = Number(dados.inatividade_minutos) || 0
    }
  }

  async function entrar(credenciais) {
    const { data } = await http.post('/auth/login', credenciais)
    token.value = data.token
    usuario.value = data.usuario
    guardarSessao(data.sessao)
    guardarToken(data.token)
    return data.usuario
  }

  async function registrar(dados) {
    const { data } = await http.post('/auth/registrar', dados)
    token.value = data.token
    usuario.value = data.usuario
    guardarToken(data.token)
    await restaurarSessao()
    return usuario.value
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
      guardarSessao(data.sessao)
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
    inatividadeMinutos,
    autenticado,
    nivel,
    nivelRotulo,
    telaInicial,
    empresa,
    pode,
    entrar,
    registrar,
    atualizarUsuario,
    atualizarEmpresa,
    sair,
    encerrarSessaoLocal,
    restaurarSessao,
  }
})
