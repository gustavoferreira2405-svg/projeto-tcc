<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import AvisoDeInatividade from '@/components/conta/AvisoDeInatividade.vue'
import SimboloMarca from '@/components/marca/SimboloMarca.vue'
import MenuLancar from '@/components/navegacao/MenuLancar.vue'
import MenuUsuario from '@/components/navegacao/MenuUsuario.vue'
import IconeNavegacao from '@/components/ui/IconeNavegacao.vue'
import { atalhosPermitidos, gruposPermitidos, itensDaContaPermitidos } from '@/navegacao'
import { useAlertasStore } from '@/stores/alertas'
import { useAuthStore } from '@/stores/auth'
import { useAvisosStore } from '@/stores/avisos'

const auth = useAuthStore()
const alertas = useAlertasStore()
const route = useRoute()
const router = useRouter()

watch(
  () => route.path,
  () => {
    if (auth.autenticado) alertas.atualizar()
  },
  { immediate: true },
)

const rotuloAlertas = computed(() => {
  if (!alertas.total) return 'Alertas de estoque: nada precisa de atenção'
  return alertas.total === 1
    ? 'Alertas de estoque: 1 item precisa de atenção'
    : `Alertas de estoque: ${alertas.total} itens precisam de atenção`
})

const menuAberto = ref(false)
const navegacao = ref(null)

const grupos = computed(() => gruposPermitidos(auth.pode))

const conta = computed(() => itensDaContaPermitidos(auth.pode))

const barra = computed(() => atalhosPermitidos(auth.pode, auth.telaInicial))

const identidade = computed(() =>
  [auth.usuario?.nome, auth.nivelRotulo].filter(Boolean).join(', '),
)

function ativo(rota) {
  const nome = String(route.name ?? '')
  return nome === rota || nome.startsWith(`${rota}.`)
}

const maisAtivo = computed(() => !barra.value.some((item) => ativo(item.rota)))

async function alternarMenu() {
  menuAberto.value = !menuAberto.value
  if (!menuAberto.value) return
  await nextTick()
  navegacao.value?.querySelector('a')?.focus()
}

function fecharMenu() {
  if (!menuAberto.value) return
  menuAberto.value = false
  document.querySelector('.atalhos__mais')?.focus()
}

watch(() => route.fullPath, () => (menuAberto.value = false))

async function sair() {
  await auth.sair()
  useAvisosStore().avisar('Sessão encerrada.', 'info')
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="app">
    <a class="pular" href="#conteudo">Pular para o conteúdo</a>

    <header class="topo">
      <RouterLink class="topo__marca" :to="{ name: auth.telaInicial }">
        <SimboloMarca :tamanho="34" />
        <span class="topo__textos">
          <span class="topo__sistema">Gestão da Produção</span>
          <span class="topo__empresa">{{ auth.empresa?.nome_exibicao ?? 'Agroindústria' }}</span>
          <span class="topo__quem">{{ identidade }}</span>
        </span>
      </RouterLink>

      <div class="topo__acoes">
        <RouterLink
          class="topo__ajuda"
          :to="{ name: 'ajuda' }"
          :aria-current="ativo('ajuda') ? 'page' : undefined"
          aria-label="Central de ajuda"
          title="Central de ajuda"
        >
          <svg viewBox="0 0 20 20" width="21" height="21" aria-hidden="true">
            <circle cx="10" cy="10" r="7.4" fill="none" stroke="currentColor" stroke-width="1.6" />
            <path
              d="M7.8 7.9a2.3 2.3 0 1 1 3.3 2.1c-.7.3-1.1.9-1.1 1.6v.3"
              fill="none"
              stroke="currentColor"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
            <circle cx="10" cy="14.3" r="1" fill="currentColor" />
          </svg>
          <span class="topo__ajuda-texto">Ajuda</span>
        </RouterLink>
        <RouterLink
          class="topo__alertas"
          :to="{ name: 'estoque' }"
          :aria-label="rotuloAlertas"
          :title="rotuloAlertas"
        >
          <svg viewBox="0 0 20 20" width="21" height="21" aria-hidden="true">
            <path
              d="M10 2.8a4.6 4.6 0 0 0-4.6 4.6c0 3.6-1.6 5.3-1.6 5.3h12.4s-1.6-1.7-1.6-5.3A4.6 4.6 0 0 0 10 2.8ZM8.2 15.6a1.9 1.9 0 0 0 3.6 0"
              fill="none"
              stroke="currentColor"
              stroke-width="1.6"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
          <span v-if="alertas.total" class="topo__contador" aria-hidden="true">
            {{ alertas.total > 99 ? '99+' : alertas.total }}
          </span>
        </RouterLink>
        <MenuUsuario class="topo__usuario" :itens="conta" @sair="sair" />
        <button class="topo__sair" type="button" @click="sair">Sair</button>
      </div>
    </header>

    <AvisoDeInatividade />

    <div class="corpo">
      <nav
        id="navegacao-principal"
        ref="navegacao"
        class="navegacao"
        :class="{ 'navegacao--aberta': menuAberto }"
        aria-label="Navegação principal"
        @keydown.esc="fecharMenu"
      >
        <div class="navegacao__fixa">
          <MenuLancar class="navegacao__lancar" />

          <template v-for="grupo in grupos" :key="grupo.id">
            <p :id="`navegacao-${grupo.id}`" class="navegacao__titulo">{{ grupo.titulo }}</p>
            <ul class="navegacao__lista" :aria-labelledby="`navegacao-${grupo.id}`">
              <li v-for="item in grupo.itens" :key="item.rota">
                <RouterLink
                  class="navegacao__item"
                  :class="{ 'navegacao__item--atual': ativo(item.rota) }"
                  :aria-current="ativo(item.rota) ? 'page' : undefined"
                  :to="{ name: item.rota }"
                >
                  <IconeNavegacao :nome="item.icone" />
                  {{ item.rotulo }}
                </RouterLink>
              </li>
            </ul>
          </template>

          <div class="navegacao__conta">
            <p id="navegacao-conta" class="navegacao__titulo">Conta</p>
            <ul class="navegacao__lista" aria-labelledby="navegacao-conta">
              <li v-for="item in conta" :key="item.rota">
                <RouterLink
                  class="navegacao__item navegacao__item--simples"
                  :class="{ 'navegacao__item--atual': ativo(item.rota) }"
                  :aria-current="ativo(item.rota) ? 'page' : undefined"
                  :to="{ name: item.rota }"
                >
                  {{ item.rotulo }}
                </RouterLink>
              </li>
            </ul>
          </div>
        </div>
      </nav>

      <main id="conteudo" class="conteudo" tabindex="-1">
        <div class="conteudo__pagina" :class="{ 'conteudo__pagina--formulario': route.meta.largura === 'formulario' }">
          <RouterView />
        </div>
      </main>
    </div>

    <nav class="atalhos" aria-label="Atalhos">
      <RouterLink
        v-for="item in barra.slice(0, 2)"
        :key="item.rota"
        class="atalhos__item"
        :class="{ 'atalhos__item--atual': ativo(item.rota) }"
        :aria-current="ativo(item.rota) ? 'page' : undefined"
        :to="{ name: item.rota }"
      >
        <IconeNavegacao :nome="item.icone" />
        {{ item.rotuloCurto ?? item.rotulo }}
      </RouterLink>
      <MenuLancar variante="barra" />
      <RouterLink
        v-for="item in barra.slice(2)"
        :key="item.rota"
        class="atalhos__item"
        :class="{ 'atalhos__item--atual': ativo(item.rota) }"
        :aria-current="ativo(item.rota) ? 'page' : undefined"
        :to="{ name: item.rota }"
      >
        <IconeNavegacao :nome="item.icone" />
        {{ item.rotuloCurto ?? item.rotulo }}
      </RouterLink>
      <button
        class="atalhos__item atalhos__mais"
        :class="{ 'atalhos__item--atual': maisAtivo && !menuAberto }"
        type="button"
        :aria-expanded="menuAberto"
        aria-controls="navegacao-principal"
        @click="alternarMenu"
      >
        <IconeNavegacao nome="mais" />
        {{ menuAberto ? 'Fechar' : 'Mais' }}
      </button>
    </nav>
  </div>
</template>

<style scoped>
.app {
  --largura-menu: 252px;
  --altura-topo: 60px;
  --altura-barra: 64px;

  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.pular {
  position: absolute;
  top: -100px;
  left: 0.5rem;
  z-index: 50;
  padding: 0.65rem 1rem;
  background: var(--branco);
  color: var(--verde-900);
  font-weight: 600;
  border-radius: 0 0 var(--raio) var(--raio);
  box-shadow: var(--sombra-md);
  transition: top 0.15s;
}

.pular:focus {
  top: 0;
}

.conteudo:focus {
  outline: none;
}

.topo {
  position: sticky;
  top: 0;
  z-index: 20;
  display: flex;
  align-items: stretch;
  gap: var(--espaco-4);
  min-height: var(--altura-topo);
  padding-right: var(--espaco-5);
  background: var(--branco);
  border-bottom: 1px solid var(--borda);
  color: var(--cinza-900);
}

.topo__marca {
  display: flex;
  align-items: center;
  gap: var(--espaco-3);
  width: var(--largura-menu);
  flex-shrink: 0;
  padding: 0 var(--espaco-4);
  background: var(--casco);
  color: var(--branco);
  text-decoration: none;
}

.topo__marca:focus-visible {
  outline-color: var(--branco);
  outline-offset: -4px;
}

.topo__textos {
  display: flex;
  flex-direction: column;
  min-width: 0;
  line-height: 1.2;
}

.topo__sistema {
  font-size: var(--tipo-compacto);
  font-stretch: 108%;
  font-weight: 720;
}

.topo__empresa {
  overflow: hidden;
  font-size: var(--tipo-meta);
  color: var(--casco-texto);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.topo__acoes {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
  margin-left: auto;
}

.topo__quem {
  display: none;
}

.topo__sair {
  min-height: var(--alvo);
  padding: 0 var(--espaco-3);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio-sm);
  background: var(--branco);
  color: var(--cinza-900);
  font: inherit;
  font-size: var(--tipo-rotulo);
  font-weight: 600;
  cursor: pointer;
}

.topo__sair:hover {
  background: var(--cinza-100);
}

.topo__ajuda {
  display: inline-flex;
  align-items: center;
  gap: var(--espaco-2);
  min-height: var(--alvo);
  padding: 0 var(--espaco-3);
  border-radius: var(--raio-sm);
  color: var(--cinza-700);
  font-size: var(--tipo-rotulo);
  font-weight: 600;
  text-decoration: none;
}

.topo__ajuda:hover {
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.topo__ajuda[aria-current='page'] {
  background: var(--verde-100);
  color: var(--verde-900);
}

.topo__alertas {
  position: relative;
  display: inline-grid;
  place-items: center;
  width: var(--alvo);
  height: var(--alvo);
  border-radius: var(--raio-sm);
  color: var(--cinza-700);
}

.topo__alertas:hover {
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.topo__contador {
  position: absolute;
  top: 4px;
  right: 2px;
  min-width: 20px;
  height: 20px;
  padding: 0 4px;
  border: 2px solid var(--branco);
  border-radius: 10px;
  background: var(--vermelho-600);
  color: var(--branco);
  font-size: var(--tipo-mini);
  font-weight: 700;
  line-height: 16px;
  text-align: center;
  font-variant-numeric: tabular-nums;
}

.corpo {
  flex: 1;
  display: flex;
  align-items: flex-start;
}

.navegacao {
  align-self: stretch;
  width: var(--largura-menu);
  flex-shrink: 0;
  background: var(--casco);
  color: var(--casco-texto);
}

.navegacao__fixa {
  position: sticky;
  top: var(--altura-topo);
  z-index: 10;
  max-height: calc(100vh - var(--altura-topo));
  overflow-y: auto;
  padding: var(--espaco-4) var(--espaco-3) var(--espaco-6);
  scrollbar-width: thin;
}

.navegacao :focus-visible {
  outline-color: var(--branco);
}

.navegacao__lancar {
  margin-bottom: var(--espaco-2);
}

.navegacao__lista {
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.navegacao__titulo {
  margin: var(--espaco-4) 0 var(--espaco-1);
  padding-left: var(--espaco-3);
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--casco-apagado);
}

.navegacao__item {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
  min-height: 40px;
  padding: 0 var(--espaco-3);
  border-radius: var(--raio-sm);
  color: var(--casco-texto);
  font-weight: 500;
  font-size: var(--tipo-compacto);
  text-decoration: none;
}

.navegacao__item:hover {
  background: var(--casco-realce);
  color: var(--branco);
}

.navegacao__item--atual,
.navegacao__item--atual:hover {
  background: var(--branco);
  color: var(--verde-900);
  font-weight: 700;
}

.navegacao__conta {
  display: none;
}

.conteudo {
  flex: 1;
  min-width: 0;
  padding: var(--espaco-6) var(--espaco-6) var(--espaco-7);
}

.conteudo__pagina {
  width: 100%;
  max-width: var(--largura-pagina);
  margin-inline: auto;
}

.conteudo__pagina--formulario {
  max-width: var(--largura-formulario);
}

.atalhos {
  display: none;
}

@media (max-width: 860px) {
  .topo {
    align-items: center;
    gap: var(--espaco-2);
    min-height: 56px;
    padding: var(--espaco-2) var(--espaco-3);
  }

  .topo__marca {
    width: auto;
    min-width: 0;
    min-height: var(--alvo);
    padding: 0;
    gap: var(--espaco-2);
    background: transparent;
    color: var(--cinza-900);
    border-radius: var(--raio-sm);
  }

  .topo__marca :deep(.simbolo__fundo) {
    fill: var(--casco);
  }

  .topo__marca:focus-visible {
    outline-color: var(--verde-500);
    outline-offset: 2px;
  }

  .topo__sistema {
    display: none;
  }

  .topo__empresa {
    font-size: var(--tipo-corpo);
    font-stretch: var(--largura-titulo);
    font-weight: 720;
    color: var(--cinza-900);
  }

  .topo__usuario {
    display: none;
  }

  .topo__ajuda {
    justify-content: center;
    width: var(--alvo);
    padding: 0;
  }

  .topo__ajuda-texto {
    display: none;
  }

  .topo__quem {
    display: block;
    overflow: hidden;
    font-size: var(--tipo-meta);
    color: var(--cinza-500);
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .corpo {
    flex-direction: column;
  }

  .navegacao {
    position: fixed;
    inset: 56px 0 calc(var(--altura-barra) + env(safe-area-inset-bottom)) 0;
    z-index: 25;
    display: none;
    width: auto;
    overflow-y: auto;
  }

  .navegacao__fixa {
    position: static;
    max-height: none;
    overflow: visible;
    padding: var(--espaco-4) var(--espaco-4) var(--espaco-6);
  }

  .navegacao--aberta {
    display: block;
  }

  .navegacao__lancar {
    display: none;
  }

  .navegacao__item {
    min-height: var(--alvo);
  }

  .navegacao__conta {
    display: block;
  }

  .conteudo {
    width: 100%;
    padding: var(--espaco-4) var(--espaco-4) calc(var(--altura-barra) + var(--espaco-6) + env(safe-area-inset-bottom));
  }

  .atalhos {
    position: fixed;
    right: 0;
    bottom: 0;
    left: 0;
    z-index: 30;
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    align-items: stretch;
    min-height: var(--altura-barra);
    padding-bottom: env(safe-area-inset-bottom);
    background: var(--branco);
    border-top: 1px solid var(--borda);
  }

  .atalhos__item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    min-height: 56px;
    border: none;
    border-top: 3px solid transparent;
    background: transparent;
    color: var(--cinza-700);
    font: inherit;
    font-size: var(--tipo-mini);
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
  }

  .atalhos__item--atual {
    border-top-color: var(--casco);
    color: var(--casco);
    font-weight: 700;
  }
}
</style>
