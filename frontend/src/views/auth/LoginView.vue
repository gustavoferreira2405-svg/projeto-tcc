<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { errosDeValidacao, mensagemDeErro } from '@/api/http'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

const form = ref({ email: '', password: '' })
const erros = ref({})
const erroGeral = ref('')
const enviando = ref(false)
const senhaVisivel = ref(false)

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
    <section class="marca">
      <div class="marca__conteudo">
        <div class="marca__identidade">
          <svg class="marca__simbolo" viewBox="0 0 48 48" aria-hidden="true">
            <rect x="2" y="2" width="44" height="44" rx="12" fill="rgba(255,255,255,0.12)" />
            <path d="M24 16 L24 34" stroke="rgba(255,255,255,0.5)" stroke-width="2" />
            <rect x="11" y="13" width="26" height="5" rx="2.5" fill="#ffffff" />
            <rect x="16" y="22" width="16" height="4" rx="2" fill="rgba(255,255,255,0.6)" />
            <circle cx="24" cy="34" r="4.5" fill="#ffffff" />
          </svg>
          <div>
            <p class="marca__nome">Gestão da Produção</p>
            <p class="marca__setor">Agroindústria</p>
          </div>
        </div>

        <svg class="fluxo" viewBox="0 0 440 186" role="img" aria-labelledby="fluxo-titulo">
          <title id="fluxo-titulo">
            O recebimento e o lote de produção derivam estoque, rastreabilidade, custo de
            matéria-prima e indicadores.
          </title>

          <g class="fluxo__caixa">
            <rect x="1" y="30" width="150" height="42" rx="8" />
            <rect x="1" y="112" width="150" height="42" rx="8" />
          </g>

          <g class="fluxo__rotulo">
            <text x="76" y="56">Recebimento</text>
            <text x="76" y="138">Lote de produção</text>
          </g>

          <g class="fluxo__linha">
            <path d="M151 51 C 178 51, 178 93, 200 93" />
            <path d="M151 133 C 178 133, 178 93, 200 93" />
            <path d="M200 93 C 228 93, 228 17, 258 17" />
            <path d="M200 93 C 228 93, 228 68, 258 68" />
            <path d="M200 93 C 228 93, 228 119, 258 119" />
            <path d="M200 93 C 228 93, 228 170, 258 170" />
          </g>

          <circle class="fluxo__no" cx="200" cy="93" r="4" />

          <g class="fluxo__derivado">
            <text x="268" y="22">Estoque</text>
            <text x="268" y="73">Rastreabilidade</text>
            <text x="268" y="124">Custo de matéria-prima</text>
            <text x="268" y="175">Indicadores</text>
          </g>
        </svg>

        <p class="marca__legenda">Dois registros à esquerda. Tudo à direita é calculado.</p>
      </div>
    </section>

    <section class="acesso">
      <div class="acesso__caixa">
        <header class="acesso__cabecalho">
          <h2>Entrar</h2>
          <p class="texto-secundario">Use o e-mail cadastrado na agroindústria.</p>
        </header>

        <p v-if="erroGeral" class="alerta alerta--erro" role="alert">{{ erroGeral }}</p>

        <form class="acesso__form" novalidate @submit.prevent="entrar">
          <div class="campo">
            <label class="campo__rotulo" for="email">E-mail</label>
            <input
              id="email"
              v-model="form.email"
              class="campo__entrada"
              type="email"
              autocomplete="username"
              inputmode="email"
              placeholder="voce@suaempresa.com.br"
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
            <div class="senha">
              <input
                id="senha"
                v-model="form.password"
                class="campo__entrada senha__entrada"
                :type="senhaVisivel ? 'text' : 'password'"
                autocomplete="current-password"
                required
                :aria-invalid="Boolean(erros.password)"
                :aria-describedby="erros.password ? 'erro-senha' : undefined"
              />
              <button
                v-if="form.password"
                class="senha__olho"
                type="button"
                :aria-label="senhaVisivel ? 'Ocultar senha' : 'Mostrar senha'"
                :aria-pressed="senhaVisivel"
                @click="senhaVisivel = !senhaVisivel"
              >
                {{ senhaVisivel ? 'ocultar' : 'mostrar' }}
              </button>
            </div>
            <span v-if="erros.password" id="erro-senha" class="campo__erro" role="alert">
              {{ erros.password }}
            </span>
          </div>

          <button class="botao botao--primario botao--bloco" type="submit" :disabled="enviando">
            <span v-if="enviando" class="girando" aria-hidden="true" />
            {{ enviando ? 'Entrando…' : 'Entrar' }}
          </button>
        </form>

        <p class="acesso__rodape">
          Esqueceu a senha? Fale com o administrador da agroindústria.
        </p>
      </div>
    </section>
  </div>
</template>

<style scoped>
.login {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.05fr 1fr;
  background: var(--branco);
}

.marca {
  position: relative;
  display: flex;
  align-items: center;
  overflow: hidden;
  padding: clamp(2rem, 4vw, 3.5rem);
  color: var(--branco);
  background:
    radial-gradient(120% 90% at 15% 0%, #21723f 0%, transparent 55%),
    linear-gradient(155deg, var(--verde-900) 0%, #0d3520 100%);
}

.marca__conteudo {
  position: relative;
  z-index: 1;
  display: flex;
  flex-direction: column;
  gap: 2.25rem;
  width: 100%;
  max-width: 30rem;
}

.marca__identidade {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.marca__simbolo {
  width: 48px;
  height: 48px;
  flex-shrink: 0;
}

.marca__nome {
  margin: 0;
  font-size: 1.05rem;
  font-weight: 600;
  letter-spacing: 0.01em;
}

.marca__setor {
  margin: 0;
  font-size: 0.8125rem;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: rgba(255, 255, 255, 0.62);
}

.fluxo {
  width: 100%;
  height: auto;
}

.fluxo__caixa rect {
  fill: rgba(255, 255, 255, 0.09);
  stroke: rgba(255, 255, 255, 0.28);
  stroke-width: 1;
}

.fluxo__rotulo text {
  fill: var(--branco);
  font-size: 14px;
  font-weight: 600;
  text-anchor: middle;
}

.fluxo__linha path {
  fill: none;
  stroke: rgba(255, 255, 255, 0.28);
  stroke-width: 1.25;
}

.fluxo__no {
  fill: var(--verde-500);
}

.fluxo__derivado text {
  fill: rgba(255, 255, 255, 0.78);
  font-size: 14px;
}

.marca__legenda {
  margin: 0;
  font-size: 0.875rem;
  color: rgba(255, 255, 255, 0.55);
}

.acesso {
  display: grid;
  place-items: center;
  padding: 3rem 1.5rem;
}

.acesso__caixa {
  width: 100%;
  max-width: 24rem;
  display: flex;
  flex-direction: column;
  gap: 1.75rem;
}

.acesso__cabecalho h2 {
  font-size: 1.75rem;
  letter-spacing: -0.01em;
  color: var(--cinza-900);
}

.acesso__cabecalho p {
  margin: 0.4rem 0 0;
}

.acesso__form {
  display: flex;
  flex-direction: column;
  gap: 1.15rem;
}

.acesso__form .campo__entrada {
  height: 48px;
  font-size: 1rem;
}

.acesso__form .botao {
  height: 48px;
  margin-top: 0.35rem;
  font-size: 1rem;
  gap: 0.6rem;
}

.senha {
  position: relative;
}

.senha__entrada {
  padding-right: 5.25rem;
}

.senha__olho {
  position: absolute;
  top: 50%;
  right: 0.5rem;
  transform: translateY(-50%);
  padding: 0.35rem 0.5rem;
  border: 0;
  border-radius: var(--raio-sm);
  background: none;
  font: inherit;
  font-size: 0.8125rem;
  color: var(--verde-700);
  cursor: pointer;
}

.senha__olho:hover {
  background: var(--verde-100);
}

.acesso__rodape {
  margin: 0;
  font-size: 0.875rem;
  color: var(--cinza-500);
}

.girando {
  width: 15px;
  height: 15px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: var(--branco);
  border-radius: 50%;
  animation: girar 0.7s linear infinite;
}

@keyframes girar {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .girando {
    animation: none;
  }
}

@media (max-width: 900px) {
  .login {
    grid-template-columns: 1fr;
    grid-template-rows: auto 1fr;
  }

  .marca {
    padding: 1.75rem 1.5rem;
  }

  .marca__conteudo {
    gap: 1.25rem;
    max-width: none;
  }

  .fluxo {
    display: none;
  }

  .marca__legenda {
    display: none;
  }

  .acesso {
    padding: 2.25rem 1.5rem 3rem;
  }
}
</style>
