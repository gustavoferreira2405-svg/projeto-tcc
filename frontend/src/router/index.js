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
    meta: { titulo: 'Minha conta', largura: 'formulario' },
  },
  {
    path: '/empresa',
    name: 'empresa',
    component: () => import('@/views/conta/EmpresaView.vue'),
    meta: { titulo: 'Empresa', largura: 'formulario' },
  },
  {
    path: '/ajuda/:topico?',
    name: 'ajuda',
    component: () => import('@/views/ajuda/CentralDeAjudaView.vue'),
    meta: { titulo: 'Central de ajuda' },
  },
  {
    path: '/admin/usuarios',
    name: 'admin.usuarios',
    component: () => import('@/views/admin/UsuariosView.vue'),
    meta: { titulo: 'Usuários', permissao: 'usuarios.gerenciar' },
  },
  {
    path: '/admin/auditoria',
    name: 'admin.auditoria',
    component: () => import('@/views/admin/AuditoriaView.vue'),
    meta: { titulo: 'Auditoria', permissao: 'auditoria.ver' },
  },
  {
    path: '/',
    name: 'raiz',
    component: () => import('@/views/inicio/InicioView.vue'),
    beforeEnter: () => ({ name: useAuthStore().telaInicial, replace: true }),
  },
  {
    path: '/inicio',
    name: 'inicio',
    component: () => import('@/views/inicio/InicioView.vue'),
    meta: { titulo: 'Início', permissao: 'inicio.ver' },
  },
  {
    path: '/painel',
    name: 'painel',
    component: () => import('@/views/dashboard/PainelView.vue'),
    meta: { titulo: 'Painel gerencial', permissao: 'painel.ver' },
  },

  {
    path: '/recebimentos',
    name: 'recebimentos',
    component: () => import('@/views/estoque/RecebimentosView.vue'),
    meta: { titulo: 'Recebimentos', permissao: 'entradas.consultar' },
  },
  {
    path: '/recebimentos/importar',
    name: 'recebimentos.importar',
    component: () => import('@/views/estoque/ImportarNfeView.vue'),
    meta: { titulo: 'Importar nota fiscal', permissao: 'entradas.registrar', largura: 'formulario' },
  },
  {
    path: '/estoque',
    name: 'estoque',
    component: () => import('@/views/estoque/EstoqueView.vue'),
    meta: { titulo: 'Estoque', permissao: 'estoque.consultar' },
  },

  {
    path: '/lotes',
    name: 'lotes',
    component: () => import('@/views/lotes/ListaLotesView.vue'),
    meta: { titulo: 'Lotes de produção', permissao: 'lotes.consultar' },
  },
  {
    path: '/lotes/novo',
    name: 'lotes.novo',
    component: () => import('@/views/lotes/FormLoteView.vue'),
    meta: { titulo: 'Registrar lote', permissao: 'lotes.registrar', largura: 'formulario' },
  },
  {
    path: '/lotes/:id/editar',
    name: 'lotes.editar',
    component: () => import('@/views/lotes/FormLoteView.vue'),
    props: true,
    meta: { titulo: 'Editar lote', permissao: 'lotes.registrar', largura: 'formulario' },
  },
  {
    path: '/lotes/:id',
    name: 'lotes.detalhe',
    component: () => import('@/views/lotes/DetalheLoteView.vue'),
    props: true,
    meta: { titulo: 'Detalhe do lote', permissao: 'lotes.consultar' },
  },

  {
    path: '/expedicoes',
    name: 'expedicoes',
    component: () => import('@/views/expedicoes/ListaExpedicoesView.vue'),
    meta: { titulo: 'Expedições', permissao: 'saidas.consultar' },
  },
  {
    path: '/expedicoes/nova',
    name: 'expedicoes.nova',
    component: () => import('@/views/expedicoes/FormExpedicaoView.vue'),
    meta: { titulo: 'Registrar expedição', permissao: 'saidas.registrar', largura: 'formulario' },
  },
  {
    path: '/expedicoes/:id/editar',
    name: 'expedicoes.editar',
    component: () => import('@/views/expedicoes/FormExpedicaoView.vue'),
    props: true,
    meta: { titulo: 'Editar expedição', permissao: 'saidas.registrar', largura: 'formulario' },
  },
  {
    path: '/expedicoes/:id',
    name: 'expedicoes.detalhe',
    component: () => import('@/views/expedicoes/DetalheExpedicaoView.vue'),
    props: true,
    meta: { titulo: 'Expedição', permissao: 'saidas.consultar' },
  },
  {
    path: '/rastreabilidade',
    name: 'rastreabilidade',
    component: () => import('@/views/rastreabilidade/RastreabilidadeView.vue'),
    meta: { titulo: 'Rastreabilidade', permissao: 'rastreabilidade.consultar' },
  },

  {
    path: '/custos',
    name: 'custos',
    component: () => import('@/views/custos/CustosView.vue'),
    meta: { titulo: 'Custo de matéria-prima', permissao: 'custos.ver' },
  },

  {
    path: '/cadastros/produtos',
    name: 'cadastros.produtos',
    component: () => import('@/views/cadastros/ProdutosView.vue'),
    meta: { titulo: 'Produtos', permissao: 'cadastros.consultar' },
  },
  {
    path: '/cadastros/materias-primas',
    name: 'cadastros.materias-primas',
    component: () => import('@/views/cadastros/MateriasPrimasView.vue'),
    meta: { titulo: 'Matérias-primas', permissao: 'cadastros.consultar' },
  },
  {
    path: '/cadastros/clientes',
    name: 'cadastros.clientes',
    component: () => import('@/views/cadastros/ClientesView.vue'),
    meta: { titulo: 'Clientes', permissao: 'cadastros.consultar' },
  },
  {
    path: '/cadastros/fornecedores',
    name: 'cadastros.fornecedores',
    component: () => import('@/views/cadastros/FornecedoresView.vue'),
    meta: { titulo: 'Fornecedores', permissao: 'cadastros.consultar' },
  },

  {
    path: '/acesso-negado',
    name: 'acesso-negado',
    component: () => import('@/views/AcessoNegadoView.vue'),
    meta: { titulo: 'Acesso negado' },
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
  scrollBehavior: (to) => (to.name === 'ajuda' && to.params.topico ? false : { top: 0 }),
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  const tinhaSessao = Boolean(auth.token)

  if (auth.token && !auth.usuario) {
    await auth.restaurarSessao()
  }

  if (!to.meta.publico && !auth.autenticado) {
    return {
      name: 'login',
      query: { destino: to.fullPath, ...(tinhaSessao ? { motivo: 'sessao' } : {}) },
    }
  }

  if (to.meta.somenteVisitante && auth.autenticado) {
    return { name: auth.telaInicial }
  }

  if (to.meta.permissao && !auth.pode(to.meta.permissao)) {
    return { name: 'acesso-negado', query: { de: to.fullPath } }
  }

  return true
})

router.afterEach((to, _from, falha) => {
  if (falha) return

  document.title = to.meta.titulo
    ? `${to.meta.titulo} · Gestão da Produção`
    : 'Gestão da Produção'
})

export function podeAbrir(destino) {
  const auth = useAuthStore()
  const rota = router.resolve(destino)

  return rota.name !== 'nao-encontrado' && (!rota.meta.permissao || auth.pode(rota.meta.permissao))
}

export default router
