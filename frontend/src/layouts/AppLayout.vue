<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()

const menuAberto = ref(false)

const modulos = [
  { rota: 'painel', rotulo: 'Painel', icone: '▦' },
  { rota: 'recebimentos', rotulo: 'Recebimentos', icone: '⇥' },
  { rota: 'lotes', rotulo: 'Lotes de produção', icone: '▣' },
  { rota: 'expedicoes', rotulo: 'Expedições', icone: '⇤' },
  { rota: 'estoque', rotulo: 'Estoque', icone: '▤' },
  { rota: 'rastreabilidade', rotulo: 'Rastreabilidade', icone: '⇄' },
  { rota: 'custos', rotulo: 'Custo de MP', icone: '₵' },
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

watch(() => route.fullPath, () => (menuAberto.value = false))

async function sair() {
  await auth.sair()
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
        <span aria-hidden="true">☰</span>
        <span class="apenas-leitor">Abrir menu de navegação</span>
      </button>
      <div class="topo__marca">
        <strong>Gestão da Produção</strong>
        <span class="topo__subtitulo">{{ auth.empresa?.nome_exibicao ?? 'Agroindústria' }}</span>
      </div>
      <div class="topo__usuario">
        <RouterLink class="topo__identificacao" :to="{ name: 'minha-conta' }" title="Minha conta">
          <span class="topo__nome">{{ auth.usuario?.nome }}</span>
          <span class="topo__perfil">{{ auth.usuario?.perfil_rotulo }}</span>
        </RouterLink>
        <button class="botao botao--secundario topo__sair" type="button" @click="sair">Sair</button>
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
              <span class="navegacao__icone" aria-hidden="true">{{ modulo.icone }}</span>
              {{ modulo.rotulo }}
            </RouterLink>
          </li>
        </ul>
        <p class="navegacao__titulo">Cadastros</p>
        <ul class="navegacao__lista">
          <li v-for="cadastro in cadastros" :key="cadastro.rota">
            <RouterLink class="navegacao__item navegacao__item--secundario" :to="{ name: cadastro.rota }">
              {{ cadastro.rotulo }}
            </RouterLink>
          </li>
        </ul>
        <p class="navegacao__titulo">Conta</p>
        <ul class="navegacao__lista">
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
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.6rem 1rem;
  background: var(--verde-900);
  color: var(--branco);
  position: sticky;
  top: 0;
  z-index: 20;
}

.topo__menu {
  display: none;
  min-width: var(--alvo);
  min-height: var(--alvo);
  font-size: 1.25rem;
  background: transparent;
  border: 1px solid rgba(255, 255, 255, 0.3);
  border-radius: var(--raio-sm);
  color: var(--branco);
  cursor: pointer;
}

.topo__marca {
  display: flex;
  flex-direction: column;
  line-height: 1.2;
}

.topo__subtitulo {
  font-size: 0.75rem;
  opacity: 0.75;
}

.topo__usuario {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 0.85rem;
}

.topo__identificacao {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  line-height: 1.2;
  padding: 0.3rem 0.5rem;
  border-radius: var(--raio-sm);
  color: inherit;
  text-decoration: none;
}

.topo__identificacao:hover {
  background: rgba(255, 255, 255, 0.1);
}

.topo__nome {
  font-size: 0.9375rem;
  font-weight: 600;
}

.topo__perfil {
  font-size: 0.75rem;
  opacity: 0.75;
}

.topo__sair {
  min-height: 36px;
  padding: 0 0.85rem;
}

.corpo {
  flex: 1;
  display: flex;
  align-items: flex-start;
}

.navegacao {
  width: 248px;
  flex-shrink: 0;
  padding: 1.25rem 0.85rem;
  background: var(--branco);
  border-right: 1px solid var(--borda);
  position: sticky;
  top: 60px;
  align-self: stretch;
}

.navegacao__lista {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 0.15rem;
}

.navegacao__titulo {
  margin: 1.5rem 0 0.5rem;
  padding-left: 0.75rem;
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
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
  text-decoration: none;
  font-weight: 600;
  font-size: 0.9375rem;
}

.navegacao__item:hover {
  background: var(--cinza-100);
}

.navegacao__item.router-link-active {
  background: var(--verde-100);
  color: var(--verde-900);
  font-weight: 700;
}

.navegacao__item--secundario {
  font-weight: 500;
  padding-left: 1.6rem;
}

.navegacao__icone {
  font-size: 1.05rem;
  width: 1.2rem;
  text-align: center;
}

.conteudo {
  flex: 1;
  min-width: 0;
  padding: 1.5rem;
  max-width: 1280px;
}

@media (max-width: 860px) {
  .topo__menu {
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .topo__identificacao {
    display: none;
  }

  .corpo {
    flex-direction: column;
  }

  .navegacao {
    display: none;
    width: 100%;
    position: static;
    border-right: none;
    border-bottom: 1px solid var(--cinza-300);
  }

  .navegacao--aberta {
    display: block;
  }

  .conteudo {
    padding: 1rem;
    width: 100%;
  }
}
</style>
