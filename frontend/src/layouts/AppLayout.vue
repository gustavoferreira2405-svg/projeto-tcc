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
  align-items: stretch;
  gap: var(--espaco-4);
  min-height: 60px;
  padding-right: var(--espaco-5);
  background: var(--branco);
  border-bottom: 1px solid var(--borda);
  color: var(--cinza-900);
}

.topo__menu {
  display: none;
  align-self: center;
  min-width: var(--alvo);
  min-height: var(--alvo);
  align-items: center;
  justify-content: center;
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio-sm);
  background: var(--branco);
  color: var(--cinza-900);
  cursor: pointer;
}

.topo__marca {
  display: flex;
  align-items: center;
  gap: var(--espaco-3);
  width: 252px;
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
  font-weight: 700;
  font-size: var(--tipo-compacto);
}

.topo__empresa {
  overflow: hidden;
  font-size: var(--tipo-meta);
  color: var(--casco-texto);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.topo__usuario {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
  margin-left: auto;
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

.topo__identificacao {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
  min-height: var(--alvo);
  padding: 0 var(--espaco-3) 0 var(--espaco-1);
  border-radius: var(--raio-sm);
  color: inherit;
  text-decoration: none;
}

.topo__identificacao:hover {
  background: var(--cinza-100);
}

.topo__avatar {
  display: inline-grid;
  place-items: center;
  width: 34px;
  height: 34px;
  border-radius: 50%;
  background: var(--verde-100);
  color: var(--verde-900);
  font-size: var(--tipo-meta);
  font-weight: 700;
}

.topo__quem {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.topo__nome {
  font-size: var(--tipo-compacto);
  font-weight: 600;
}

.topo__perfil {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.topo__sair {
  min-height: var(--alvo);
  padding: 0 var(--espaco-4);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio-sm);
  background: var(--branco);
  color: var(--cinza-900);
  font: inherit;
  font-weight: 600;
  cursor: pointer;
}

.topo__sair:hover {
  background: var(--cinza-100);
  border-color: var(--cinza-500);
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
  padding: var(--espaco-4) var(--espaco-3) var(--espaco-6);
  background: var(--casco);
  color: var(--casco-texto);
}

.navegacao :focus-visible {
  outline-color: var(--branco);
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
  margin: var(--espaco-5) 0 var(--espaco-1);
  padding-left: var(--espaco-3);
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--casco-apagado);
}

.navegacao__item {
  display: flex;
  align-items: center;
  gap: var(--espaco-3);
  min-height: var(--alvo);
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

.navegacao__item.router-link-active {
  background: var(--branco);
  color: var(--verde-900);
  font-weight: 700;
}

.navegacao__item--secundario {
  padding-left: 2.45rem;
}

.conteudo {
  flex: 1;
  min-width: 0;
  max-width: 1280px;
  padding: var(--espaco-6);
}

@media (max-width: 860px) {
  .topo {
    align-items: center;
    gap: var(--espaco-2);
    padding: var(--espaco-2) var(--espaco-3);
  }

  .topo__menu {
    display: inline-flex;
  }

  .topo__marca {
    width: auto;
    min-width: var(--alvo);
    min-height: var(--alvo);
    padding: 0 var(--espaco-3) 0 var(--espaco-1);
    border-radius: var(--raio-sm);
  }

  .topo__marca:focus-visible {
    outline-color: var(--verde-500);
    outline-offset: 2px;
  }

  .topo__quem {
    display: none;
  }

  .topo__identificacao {
    padding: 0 var(--espaco-1);
  }

  .corpo {
    flex-direction: column;
  }

  .navegacao {
    position: static;
    display: none;
    width: 100%;
  }

  .navegacao--aberta {
    display: block;
  }

  .conteudo {
    width: 100%;
    padding: var(--espaco-4);
  }
}

@media (max-width: 420px) {
  .topo__marca {
    justify-content: center;
    padding: 0 var(--espaco-1);
  }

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
