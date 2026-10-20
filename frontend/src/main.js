import { createPinia } from 'pinia'
import { createApp } from 'vue'

import App from './App.vue'
import http, { registrarAcessoNegado, registrarPerdaDeSessao } from './api/http'
import router from './router'
import { useAlertasStore } from './stores/alertas'
import { useAuthStore } from './stores/auth'
import { useAvisosStore } from './stores/avisos'

import './assets/base.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

const auth = useAuthStore()
registrarPerdaDeSessao(() => {
  const atual = router.currentRoute.value
  auth.encerrarSessaoLocal()

  if (atual.meta.publico) return

  router.push({ name: 'login', query: { motivo: 'sessao', destino: atual.fullPath } })
})

const avisos = useAvisosStore()
registrarAcessoNegado((mensagem) => avisos.avisar(mensagem, 'erro'))

const alertas = useAlertasStore()
http.interceptors.response.use((resposta) => {
  alertas.observarGravacao(resposta.config)
  return resposta
})

app.mount('#app')
