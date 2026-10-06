import { createPinia } from 'pinia'
import { createApp } from 'vue'

import App from './App.vue'
import http, { registrarPerdaDeSessao } from './api/http'
import router from './router'
import { useAlertasStore } from './stores/alertas'
import { useAuthStore } from './stores/auth'

import './assets/base.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

const auth = useAuthStore()
registrarPerdaDeSessao(() => {
  auth.encerrarSessaoLocal()
  router.push({ name: 'login' })
})

const alertas = useAlertasStore()
http.interceptors.response.use((resposta) => {
  alertas.observarGravacao(resposta.config)
  return resposta
})

app.mount('#app')
