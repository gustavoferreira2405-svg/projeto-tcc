<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import SimboloMarca from '@/components/marca/SimboloMarca.vue'
import IconeNavegacao from '@/components/ui/IconeNavegacao.vue'
import { useAlertasStore } from '@/stores/alertas'
import { useAuthStore } from '@/stores/auth'
import { useAvisosStore } from '@/stores/avisos'

const auth = useAuthStore()
const alertas = useAlertasStore()
const route = useRoute()
const router = useRouter()

watch(() => route.path, () => alertas.atualizar(), { immediate: true })

const rotuloAlertas = computed(() => {
  if (!alertas.total) return 'Alertas de estoque: nada precisa de atenção'
  return alertas.total === 1
    ? 'Alertas de estoque: 1 item precisa de atenção'
    : `Alertas de estoque: ${alertas.total} itens precisam de atenção`
})

const menuAberto = ref(false)

const modulos = [
  { rota: 'painel', rotulo: 'Painel', icone: 'painel' },
  { rota: 'recebimentos', rotulo: 'Recebimentos', icone: 'recebimentos' },
  { rota: 'lotes', rotulo: 'Lotes de produção', icone: 'lotes' },
  { rota: 'expedicoes', rotulo: 'Expedições', icone: 'expedicoes' },
  { rota: 'estoque', rotulo: 'Estoque', icone: 'estoque' },
  { rota: 'rastreabilidade', rotulo: 'Rastreabilidade', icone: 'rastreabilidade' },
  { rota: 'custos', rotulo: 'Custo de matéria-prima', icone: 'custos' },
]

const cadastros = [
  { rota: 'cadastros.produtos', rotulo: 'Produtos' },
  { rota: 'cadastros.materias-primas', rotulo: 'Matérias-primas' },
  { rota: 'cadastros.fornecedores', rotulo: 'Fornecedores' },
  { rota: 'cadastros.clientes', rotulo: 'Clientes' },
]

const conta = computed(() => [
  { rota: 'minha-conta', rotulo: 'Minha conta' },
  { rota: 'empresa', rotulo: 'Empresa' },
  ...(auth.gerenciaUsuarios
    ? [
        { rota: 'admin.usuarios', rotulo: 'Usuários' },
        { rota: 'admin.auditoria', rotulo: 'Auditoria' },
      ]
    : []),
])

const iniciais = computed(() =>
  (auth.usuario?.nome ?? '')
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte[0].toUpperCase())
    .join(''),
)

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
      <button
        class="topo__menu"
        type="button"
        :aria-expanded="menuAberto"
        aria-controls="navegacao-principal"
        @click="menuAberto = !menuAberto"
      >
        <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true">
          <path
            :d="menuAberto ? 'M5 5l10 10M15 5 5 15' : 'M3 5.5h14M3 10h14M3 14.5h14'"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
          />
        </svg>
        <span class="apenas-leitor">{{ menuAberto ? 'Fechar menu de navegação' : 'Abrir menu de navegação' }}</span>
      </button>

      <RouterLink class="topo__marca" :to="{ name: 'painel' }">
        <SimboloMarca :tamanho="34" />
        <span class="topo__textos">
          <span class="topo__sistema">Gestão da Produção</span>
          <span class="topo__empresa">{{ auth.empresa?.nome_exibicao ?? 'Agroindústria' }}</span>
        </span>
      </RouterLink>

      <div class="topo__usuario">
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
        <RouterLink class="topo__identificacao" :to="{ name: 'minha-conta' }">
          <span class="topo__avatar" aria-hidden="true">{{ iniciais }}</span>
          <span class="topo__quem">
            <span class="topo__nome">{{ auth.usuario?.nome }}</span>
            <span class="topo__perfil">{{ auth.usuario?.perfil_rotulo }}</span>
          </span>
          <span class="apenas-leitor">, abrir minha conta</span>
        </RouterLink>
        <button class="topo__sair" type="button" @click="sair">Sair</button>
      </div>
    </header>

    <div class="corpo">
      <nav
        id="navegacao-principal"
        class="navegacao"
        :class="{ 'navegacao--aberta': menuAberto }"
        aria-label="Navegação principal"
      >
        <ul class="navegacao__lista">
          <li v-for="modulo in modulos" :key="modulo.rota">
            <RouterLink class="navegacao__item" :to="{ name: modulo.rota }">
              <IconeNavegacao :nome="modulo.icone" />
              {{ modulo.rotulo }}
            </RouterLink>
          </li>
        </ul>

        <p id="navegacao-cadastros" class="navegacao__titulo">Cadastros</p>
        <ul class="navegacao__lista" aria-labelledby="navegacao-cadastros">
          <li v-for="cadastro in cadastros" :key="cadastro.rota">
            <RouterLink class="navegacao__item navegacao__item--secundario" :to="{ name: cadastro.rota }">
              {{ cadastro.rotulo }}
            </RouterLink>
          </li>
        </ul>

        <p id="navegacao-conta" class="navegacao__titulo">Conta</p>
        <ul class="navegacao__lista" aria-labelledby="navegacao-conta">
          <li v-for="item in conta" :key="item.rota">
            <RouterLink class="navegacao__item navegacao__item--secundario" :to="{ name: item.rota }">
              {{ item.rotulo }}
            </RouterLink>
          </li>
        </ul>
      </nav>

      <main id="conteudo" class="conteudo" tabindex="-1">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<style scoped>
.app {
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
  align-items: center;
  gap: 1rem;
  min-height: 60px;
  padding: 0.5rem 1.25rem;
  background: var(--verde-900);
  color: var(--branco);
}

.topo__menu {
  display: none;
  min-width: var(--alvo);
  min-height: var(--alvo);
  align-items: center;
  justify-content: center;
  border: 1px solid rgba(255, 255, 255, 0.28);
  border-radius: var(--raio-sm);
  background: transparent;
  color: var(--branco);
  cursor: pointer;
}

.topo__marca {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  padding: 0.2rem 0.4rem 0.2rem 0.2rem;
  border-radius: var(--raio);
  color: inherit;
  text-decoration: none;
}

.topo__textos {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.topo__sistema {
  font-weight: 700;
  font-size: 0.9375rem;
}

.topo__empresa {
  font-size: 0.8125rem;
  color: rgba(255, 255, 255, 0.75);
}

.topo__usuario {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-left: auto;
}

.topo__alertas {
  position: relative;
  display: inline-grid;
  place-items: center;
  width: var(--alvo);
  height: var(--alvo);
  border-radius: 50%;
  color: var(--branco);
}

.topo__alertas:hover {
  background: rgba(255, 255, 255, 0.1);
}

.topo__contador {
  position: absolute;
  top: 3px;
  right: 1px;
  min-width: 19px;
  height: 19px;
  padding: 0 4px;
  border: 2px solid var(--verde-900);
  border-radius: 10px;
  background: var(--vermelho-600);
  color: var(--branco);
  font-size: 0.6875rem;
  font-weight: 700;
  line-height: 15px;
  text-align: center;
}

.topo__identificacao {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.3rem 0.6rem 0.3rem 0.3rem;
  border-radius: 999px;
  color: inherit;
  text-decoration: none;
}

.topo__identificacao:hover {
  background: rgba(255, 255, 255, 0.1);
}

.topo__avatar {
  display: inline-grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: var(--verde-100);
  color: var(--verde-900);
  font-size: 0.8125rem;
  font-weight: 700;
}

.topo__quem {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.topo__nome {
  font-size: 0.9375rem;
  font-weight: 600;
}

.topo__perfil {
  font-size: 0.75rem;
  color: rgba(255, 255, 255, 0.75);
}

.topo__sair {
  min-height: 36px;
  padding: 0 0.9rem;
  border: 1px solid rgba(255, 255, 255, 0.35);
  border-radius: var(--raio-sm);
  background: transparent;
  color: var(--branco);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.topo__sair:hover {
  background: rgba(255, 255, 255, 0.12);
}

.corpo {
  flex: 1;
  display: flex;
  align-items: flex-start;
}

.navegacao {
  position: sticky;
  top: 60px;
  align-self: stretch;
  width: 252px;
  flex-shrink: 0;
  padding: 1.25rem 0.85rem;
  background: var(--branco);
  border-right: 1px solid var(--borda);
}

.navegacao__lista {
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.navegacao__titulo {
  margin: 1.5rem 0 0.4rem;
  padding-left: 0.75rem;
  font-size: 0.8125rem;
  font-weight: 600;
  letter-spacing: 0;
  color: var(--cinza-500);
}

.navegacao__item {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  min-height: var(--alvo);
  padding: 0 0.75rem;
  border-radius: var(--raio-sm);
  color: var(--cinza-700);
  font-weight: 600;
  font-size: 0.9375rem;
  text-decoration: none;
}

.navegacao__item:hover {
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.navegacao__item.router-link-active {
  background: var(--verde-100);
  color: var(--verde-900);
  font-weight: 700;
}

.navegacao__item--secundario {
  padding-left: 2.45rem;
  font-weight: 500;
}

.conteudo {
  flex: 1;
  min-width: 0;
  max-width: 1280px;
  padding: 1.75rem;
}

@media (max-width: 860px) {
  .topo {
    padding: 0.5rem 0.75rem;
    gap: 0.6rem;
  }

  .topo__menu {
    display: inline-flex;
  }

  .topo__quem {
    display: none;
  }

  .topo__identificacao {
    padding: 0.2rem;
  }

  .corpo {
    flex-direction: column;
  }

  .navegacao {
    position: static;
    display: none;
    width: 100%;
    border-right: none;
    border-bottom: 1px solid var(--borda);
  }

  .navegacao--aberta {
    display: block;
  }

  .conteudo {
    width: 100%;
    padding: 1rem;
  }
}

@media (max-width: 420px) {
  .topo__textos {
    position: absolute;
    width: 1px;
    height: 1px;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
  }
}
</style>
