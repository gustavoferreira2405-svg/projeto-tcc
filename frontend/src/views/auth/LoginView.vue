<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import { useAuthStore } from '@/stores/auth'
import LogoSistema from '@/components/ui/LogoSistema.vue'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = ref({ email: '', password: '' })
const erros = ref({})
const erroGeral = ref('')
const enviando = ref(false)
const mostrarSenha = ref(false)

const recursos = [
  'Registro de recebimento e consumo de matéria-prima',
  'Rastreabilidade do lote, da origem ao produto final',
  'Apuração de custo e rendimento por lote produzido',
]

async function entrar() {
  enviando.value = true
  erros.value = {}
  erroGeral.value = ''

  try {
    await auth.entrar(form.value)
    router.push(route.query.destino || { name: 'painel' })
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
  <div class="login">
    <!-- Painel de apresentação: diz o que o sistema faz antes de pedir a senha -->
    <aside class="login__apresentacao">
      <div class="login__apresentacao-conteudo">
        <div class="login__marca">
          <LogoSistema :tamanho="44" class="login__logo" />
          <div>
            <p class="login__marca-nome">Gestão da Produção</p>
            <p class="login__marca-tipo">Agroindústria</p>
          </div>
        </div>

        <h1 class="login__chamada">Do recebimento da matéria-prima ao custo do lote.</h1>

        <ul class="login__recursos">
          <li v-for="recurso in recursos" :key="recurso" class="login__recurso">
            <span class="login__marcador" aria-hidden="true">✓</span>
            {{ recurso }}
          </li>
        </ul>
      </div>
    </aside>

    <!-- Painel do formulário -->
    <main class="login__area">
      <div class="login__cartao">
        <header class="login__cabecalho">
          <LogoSistema :tamanho="40" class="login__logo login__logo--compacta" />
          <h2 class="login__titulo">Entrar no sistema</h2>
          <p class="texto-secundario">Informe seus dados de acesso para continuar.</p>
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
              placeholder="seu@email.com"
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
            <div class="campo-senha">
              <input
                id="senha"
                v-model="form.password"
                class="campo__entrada campo-senha__entrada"
                :type="mostrarSenha ? 'text' : 'password'"
                autocomplete="current-password"
                required
                :aria-invalid="Boolean(erros.password)"
                :aria-describedby="erros.password ? 'erro-senha' : undefined"
              />
              <button
                class="campo-senha__botao"
                type="button"
                :aria-pressed="mostrarSenha"
                @click="mostrarSenha = !mostrarSenha"
              >
                {{ mostrarSenha ? 'Ocultar' : 'Mostrar' }}
                <span class="apenas-leitor">senha</span>
              </button>
            </div>
            <span v-if="erros.password" id="erro-senha" class="campo__erro" role="alert">
              {{ erros.password }}
            </span>
          </div>

          <button
            class="botao botao--primario botao--bloco login__enviar"
            type="submit"
            :disabled="enviando"
          >
            {{ enviando ? 'Entrando…' : 'Entrar' }}
          </button>
        </form>
      </div>

      <p class="login__rodape">
        Sistema de gestão de produção, rastreabilidade e custos para agroindústrias de pequeno porte.
      </p>
    </main>
  </div>
</template>

<style scoped>
.login {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.05fr 1fr;
  background: var(--branco);
}

/* ------------------------------------------------------ Painel da esquerda */
.login__apresentacao {
  position: relative;
  display: flex;
  align-items: center;
  padding: 3rem;
  overflow: hidden;
  background:
    radial-gradient(circle at 15% 15%, rgba(255, 255, 255, 0.14) 0, transparent 45%),
    linear-gradient(160deg, var(--verde-900) 0%, var(--verde-700) 100%);
  color: var(--branco);
}

/*
  Textura discreta: pontos que remetem aos elos da rastreabilidade,
  em opacidade baixa para não competir com o texto.
*/
.login__apresentacao::after {
  content: '';
  position: absolute;
  inset: 0;
  background-image: radial-gradient(rgba(255, 255, 255, 0.16) 1.5px, transparent 1.5px);
  background-size: 26px 26px;
  opacity: 0.5;
  pointer-events: none;
}

.login__apresentacao-conteudo {
  position: relative;
  z-index: 1;
  max-width: 460px;
  margin-left: auto;
  margin-right: 3rem;
}

.login__marca {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.login__logo {
  color: rgba(255, 255, 255, 0.18);
}

.login__marca-nome {
  font-size: 1.15rem;
  font-weight: 700;
  line-height: 1.2;
}

.login__marca-tipo {
  font-size: 0.8125rem;
  opacity: 0.75;
  letter-spacing: 0.04em;
  text-transform: uppercase;
}

.login__chamada {
  margin-top: 2.5rem;
  font-size: 2rem;
  line-height: 1.22;
  font-weight: 600;
  letter-spacing: -0.015em;
}

.login__recursos {
  list-style: none;
  margin: 2.25rem 0 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.login__recurso {
  display: flex;
  align-items: flex-start;
  gap: 0.7rem;
  font-size: 0.9375rem;
  line-height: 1.45;
  opacity: 0.92;
}

.login__marcador {
  flex-shrink: 0;
  display: grid;
  place-items: center;
  width: 22px;
  height: 22px;
  margin-top: 0.1rem;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.16);
  font-size: 0.75rem;
  font-weight: 700;
}

/* ------------------------------------------------------- Painel da direita */
.login__area {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 2rem;
  padding: 3rem 2rem;
}

.login__cartao {
  width: 100%;
  max-width: 400px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.login__cabecalho {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.login__logo--compacta {
  display: none;
  color: var(--verde-700);
  margin-bottom: 0.75rem;
}

.login__titulo {
  font-size: 1.5rem;
  color: var(--cinza-900);
  letter-spacing: -0.01em;
}

.login__enviar {
  margin-top: 0.5rem;
  min-height: 48px;
  font-size: 1rem;
}

.login__rodape {
  max-width: 400px;
  margin: 0 auto;
  font-size: 0.8125rem;
  line-height: 1.5;
  color: var(--cinza-500);
  text-align: center;
}

/* Campo de senha com o botão de revelar dentro da mesma moldura */
.campo-senha {
  position: relative;
  display: flex;
}

.campo-senha__entrada {
  padding-right: 5.5rem;
}

.campo-senha__botao {
  position: absolute;
  top: 50%;
  right: 0.35rem;
  transform: translateY(-50%);
  min-height: 34px;
  padding: 0 0.6rem;
  background: transparent;
  border: none;
  border-radius: var(--raio-sm);
  font: inherit;
  font-size: 0.8125rem;
  font-weight: 600;
  color: var(--verde-700);
  cursor: pointer;
}

.campo-senha__botao:hover {
  background: var(--verde-100);
}

/* ------------------------------------------------------------ Responsivo */
@media (max-width: 900px) {
  .login {
    grid-template-columns: 1fr;
    background: var(--cinza-50);
  }

  /*
    No celular o painel de apresentação sairia empurrando o formulário para
    fora da tela: a marca reaparece acima do título, em versão compacta.
  */
  .login__apresentacao {
    display: none;
  }

  .login__logo--compacta {
    display: block;
  }

  .login__area {
    min-height: 100vh;
    padding: 2rem 1.25rem;
  }

  .login__cartao {
    padding: 1.75rem 1.5rem;
    background: var(--branco);
    border: 1px solid var(--cinza-300);
    border-radius: var(--raio);
    box-shadow: var(--sombra-md);
  }
}
</style>
