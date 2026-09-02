import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

/**
 * Estrutura de navegação dos 4 módulos.
 *
 * Repare que só o módulo de Lotes tem rotas de escrita ("novo", "editar").
 * Rastreabilidade, Custos e Painel são somente de consulta, porque derivam
 * do registro do lote.
 */
const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { publico: true, layout: 'auth', titulo: 'Entrar' },
  },
  {
    path: '/',
    redirect: { name: 'painel' },
  },
  {
    path: '/painel',
    name: 'painel',
    component: () => import('@/views/dashboard/PainelView.vue'),
    meta: { titulo: 'Painel gerencial' },
  },

  // ------------------------- Recebimento e estoque de matéria-prima
  {
    path: '/recebimentos',
    name: 'recebimentos',
    component: () => import('@/views/estoque/RecebimentosView.vue'),
    meta: { titulo: 'Recebimentos' },
  },
  {
    path: '/estoque',
    name: 'estoque',
    component: () => import('@/views/estoque/EstoqueView.vue'),
    meta: { titulo: 'Estoque de matéria-prima' },
  },

  // ------------------------------------------------- Módulo 1: Lotes
  {
    path: '/lotes',
    name: 'lotes',
    component: () => import('@/views/lotes/ListaLotesView.vue'),
    meta: { titulo: 'Lotes de produção' },
  },
  {
    path: '/lotes/novo',
    name: 'lotes.novo',
    component: () => import('@/views/lotes/FormLoteView.vue'),
    meta: { titulo: 'Registrar lote' },
  },
  {
    // Precede /lotes/:id para que "editar" não seja lido como um id.
    path: '/lotes/:id/editar',
    name: 'lotes.editar',
    component: () => import('@/views/lotes/FormLoteView.vue'),
    props: true,
    meta: { titulo: 'Editar lote' },
  },
  {
    path: '/lotes/:id',
    name: 'lotes.detalhe',
    component: () => import('@/views/lotes/DetalheLoteView.vue'),
    props: true,
    meta: { titulo: 'Detalhe do lote' },
  },

  // --------------------------------------- Módulo 2: Rastreabilidade
  {
    path: '/rastreabilidade',
    name: 'rastreabilidade',
    component: () => import('@/views/rastreabilidade/RastreabilidadeView.vue'),
    meta: { titulo: 'Rastreabilidade' },
  },

  // ------------------------------------------------ Módulo 3: Custos
  {
    path: '/custos',
    name: 'custos',
    component: () => import('@/views/custos/CustosView.vue'),
    meta: { titulo: 'Custo de matéria-prima' },
  },

  // ------------------------------------------------------- Cadastros
  {
    path: '/cadastros/produtos',
    name: 'cadastros.produtos',
    component: () => import('@/views/cadastros/ProdutosView.vue'),
    meta: { titulo: 'Produtos' },
  },
  {
    path: '/cadastros/materias-primas',
    name: 'cadastros.materias-primas',
    component: () => import('@/views/cadastros/MateriasPrimasView.vue'),
    meta: { titulo: 'Matérias-primas' },
  },
  {
    path: '/cadastros/fornecedores',
    name: 'cadastros.fornecedores',
    component: () => import('@/views/cadastros/FornecedoresView.vue'),
    meta: { titulo: 'Fornecedores' },
  },

  /*
   * As telas de Usuários e Auditoria saíram da navegação.
   *
   * O sistema opera hoje com um login único, e a gestão de contas fica para
   * quando existir cadastro próprio, troca de senha e recuperação. O que já
   * está pronto continua no lugar: as views em views/admin/, as rotas da API
   * e as Policies. Voltar a expor é reintroduzir estas duas entradas.
   *
   * O controle de acesso por perfil NÃO foi removido: continua valendo no
   * servidor para todas as operações.
   */

  {
    path: '/:pathMatch(.*)*',
    name: 'nao-encontrado',
    component: () => import('@/views/NaoEncontradoView.vue'),
    meta: { titulo: 'Página não encontrada' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  // Primeira navegação após um F5: revalida o token guardado antes de decidir.
  if (auth.token && !auth.usuario) {
    await auth.restaurarSessao()
  }

  if (!to.meta.publico && !auth.autenticado) {
    return { name: 'login', query: { destino: to.fullPath } }
  }

  if (to.name === 'login' && auth.autenticado) {
    return { name: 'painel' }
  }

  // O guard só esconde a rota; quem barra de verdade é a Policy no servidor.
  // Digitar a URL na mão não dá acesso a nada. A API responde 403.
  if (to.meta.exigePerfil && auth.perfil !== to.meta.exigePerfil) {
    return { name: 'painel' }
  }

  return true
})

router.afterEach((to) => {
  document.title = to.meta.titulo
    ? `${to.meta.titulo} · Gestão da Produção`
    : 'Gestão da Produção'
})

export default router
