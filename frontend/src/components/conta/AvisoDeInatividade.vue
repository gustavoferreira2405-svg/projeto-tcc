<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'

import http from '@/api/http'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import { useAuthStore } from '@/stores/auth'

const AVISO_ANTES_MS = 60 * 1000
const RENOVAR_A_CADA_MS = 5 * 60 * 1000
const EVENTOS = ['pointerdown', 'keydown', 'wheel', 'touchstart']

const auth = useAuthStore()
const router = useRouter()

const avisando = ref(false)
const restante = ref(60)

let ultimaAtividade = Date.now()
let ultimaRenovacao = Date.now()
let relogio = null

const limiteMs = computed(() => auth.inatividadeMinutos * 60 * 1000)

async function renovar() {
  ultimaRenovacao = Date.now()
  try {
    await http.get('/auth/me')
  } catch {
    return
  }
}

function registrarAtividade() {
  if (avisando.value) return
  ultimaAtividade = Date.now()
  if (Date.now() - ultimaRenovacao > RENOVAR_A_CADA_MS) renovar()
}

async function continuar() {
  avisando.value = false
  ultimaAtividade = Date.now()
  await renovar()
}

async function encerrar() {
  avisando.value = false
  await auth.sair()
  router.push({ name: 'login', query: { motivo: 'inatividade' } })
}

function verificar() {
  if (!limiteMs.value || !auth.autenticado) return

  const parado = Date.now() - ultimaAtividade

  if (parado >= limiteMs.value) {
    encerrar()
    return
  }

  if (parado >= limiteMs.value - AVISO_ANTES_MS) {
    avisando.value = true
    restante.value = Math.max(1, Math.ceil((limiteMs.value - parado) / 1000))
  }
}

onMounted(() => {
  EVENTOS.forEach((evento) => window.addEventListener(evento, registrarAtividade, { passive: true }))
  relogio = window.setInterval(verificar, 1000)
})

onBeforeUnmount(() => {
  EVENTOS.forEach((evento) => window.removeEventListener(evento, registrarAtividade))
  window.clearInterval(relogio)
})
</script>

<template>
  <ModalDialogo :aberto="avisando" titulo="Você ainda está usando o sistema?" largura-maxima="440px" @fechar="continuar">
    <div class="pilha pilha--sm">
      <p>
        Por segurança, o sistema sai sozinho depois de {{ auth.inatividadeMinutos }} minutos sem uso. Assim ninguém
        continua com o seu acesso num aparelho compartilhado.
      </p>
      <p class="alerta alerta--atencao">
        <strong class="alerta__rotulo">Atenção.</strong>
        Saída em <strong aria-hidden="true">{{ restante }} segundos</strong><span class="apenas-leitor">menos de um minuto</span>.
      </p>
    </div>
    <template #acoes>
      <button class="botao botao--secundario" type="button" @click="encerrar">Sair agora</button>
      <button class="botao botao--primario" type="button" @click="continuar">Continuar conectado</button>
    </template>
  </ModalDialogo>
</template>
