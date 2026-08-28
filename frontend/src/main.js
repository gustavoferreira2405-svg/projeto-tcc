import { createPinia } from 'pinia'
import { createApp } from 'vue'

import App from './App.vue'
import { registrarPerdaDeSessao } from './api/http'
import router from './router'
import { useAuthStore } from './stores/auth'

import './assets/base.css'

const app = createApp(App)

app.use(createPinia())
app.use(router)

// Se a API responder 401 em qualquer ponto, encerra a sessão e volta ao login.
const auth = useAuthStore()
registrarPerdaDeSessao(() => {
  auth.encerrarSessaoLocal()
  router.push({ name: 'login' })
})

app.mount('#app')
