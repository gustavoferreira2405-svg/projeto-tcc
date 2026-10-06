import { createRouter, createWebHistory } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { publico: true, somenteVisitante: true, layout: 'auth', titulo: 'Entrar' },
  },
  {
    path: '/criar-conta',
    name: 'criar-conta',
    component: () => import('@/views/auth/CriarContaView.vue'),
    meta: { publico: true, somenteVisitante: true, layout: 'auth', titulo: 'Criar conta' },
  },
  {
    path: '/esqueci-senha',
    name: 'esqueci-senha',
    component: () => import('@/views/auth/EsqueciSenhaView.vue'),
    meta: { publico: true, somenteVisitante: true, layout: 'auth', titulo: 'Esqueci minha senha' },
  },
  {
    path: '/redefinir-senha',
    name: 'redefinir-senha',
    component: () => import('@/views/auth/RedefinirSenhaView.vue'),
    meta: { publico: true, layout: 'auth', titulo: 'Nova senha' },
  },
  {
    path: '/minha-conta',
    name: 'minha-conta',
    component: () => import('@/views/conta/MinhaContaView.vue'),
    meta: { titulo: 'Minha conta' },
  },
  {
    path: '/empresa',
    name: 'empresa',
    component: () => import('@/views/conta/EmpresaView.vue'),
    meta: { titulo: 'Empresa' },
  },
  {
    path: '/admin/usuarios',
    name: 'admin.usuarios',
    component: () => import('@/views/admin/UsuariosView.vue'),
    meta: { titulo: 'Usuários', exigePerfil: 'admin' },
  },
  {
    path: '/admin/auditoria',
    name: 'admin.auditoria',
    component: () => import('@/views/admin/AuditoriaView.vue'),
    meta: { titulo: 'Auditoria', exigePerfil: 'admin' },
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

  {
    path: '/recebimentos',
    name: 'recebimentos',
    component: () => import('@/views/estoque/RecebimentosView.vue'),
    meta: { titulo: 'Recebimentos' },
  },
  {
    path: '/recebimentos/importar',
    name: 'recebimentos.importar',
    component: () => import('@/views/estoque/ImportarNfeView.vue'),
    meta: { titulo: 'Importar nota fiscal' },
  },
  {
    path: '/estoque',
    name: 'estoque',
    component: () => import('@/views/estoque/EstoqueView.vue'),
    meta: { titulo: 'Estoque' },
  },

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

  {
    path: '/expedicoes',
    name: 'expedicoes',
    component: () => import('@/views/expedicoes/ListaExpedicoesView.vue'),
    meta: { titulo: 'Expedições' },
  },
  {
    path: '/expedicoes/nova',
    name: 'expedicoes.nova',
    component: () => import('@/views/expedicoes/FormExpedicaoView.vue'),
    meta: { titulo: 'Registrar expedição' },
  },
  {
    path: '/expedicoes/:id/editar',
    name: 'expedicoes.editar',
    component: () => import('@/views/expedicoes/FormExpedicaoView.vue'),
    props: true,
    meta: { titulo: 'Editar expedição' },
  },
  {
    path: '/expedicoes/:id',
    name: 'expedicoes.detalhe',
    component: () => import('@/views/expedicoes/DetalheExpedicaoView.vue'),
    props: true,
    meta: { titulo: 'Expedição' },
  },
  {
    path: '/rastreabilidade',
    name: 'rastreabilidade',
    component: () => import('@/views/rastreabilidade/RastreabilidadeView.vue'),
    meta: { titulo: 'Rastreabilidade' },
  },

  {
    path: '/custos',
    name: 'custos',
    component: () => import('@/views/custos/CustosView.vue'),
    meta: { titulo: 'Custo de matéria-prima' },
  },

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
    path: '/cadastros/clientes',
    name: 'cadastros.clientes',
    component: () => import('@/views/cadastros/ClientesView.vue'),
    meta: { titulo: 'Clientes' },
  },
  {
    path: '/cadastros/fornecedores',
    name: 'cadastros.fornecedores',
    component: () => import('@/views/cadastros/FornecedoresView.vue'),
    meta: { titulo: 'Fornecedores' },
  },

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

  if (auth.token && !auth.usuario) {
    await auth.restaurarSessao()
  }

  if (!to.meta.publico && !auth.autenticado) {
    return { name: 'login', query: { destino: to.fullPath } }
  }

  if (to.meta.somenteVisitante && auth.autenticado) {
    return { name: 'painel' }
  }

  if (to.meta.exigePerfil && auth.perfil !== to.meta.exigePerfil) {
    return { name: 'painel' }
  }

  return true
})

router.afterEach((to, _from, falha) => {
  if (falha) return

  document.title = to.meta.titulo
    ? `${to.meta.titulo} · Gestão da Produção`
    : 'Gestão da Produção'
})

export default router
