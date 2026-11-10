const OPCOES = [
  'opcoes.produtos',
  'opcoes.materias_primas',
  'opcoes.fornecedores',
  'opcoes.clientes',
  'opcoes.recebimentos',
  'opcoes.lotes',
]

const TODOS = [
  'entradas.registrar',
  'entradas.consultar',
  'lotes.registrar',
  'lotes.consultar',
  'saidas.registrar',
  'saidas.consultar',
  'estoque.consultar',
  'rastreabilidade.consultar',
  'etiquetas.imprimir',
  'etiquetas.ler',
  'inicio.ver',
  'cadastros.consultar',
  ...OPCOES,
]

const GESTAO = [
  ...TODOS,
  'entradas.corrigir',
  'entradas.excluir',
  'lotes.corrigir',
  'lotes.excluir',
  'saidas.corrigir',
  'saidas.excluir',
  'custos.ver',
  'painel.ver',
  'relatorios.ver',
  'cadastros.gerenciar',
  'auditoria.ver',
]

export const PERMISSOES_DOS_NIVEIS = {
  funcionario: [...TODOS, 'entradas.corrigir_proprios', 'lotes.corrigir_proprios', 'saidas.corrigir_proprios'],
  gerente: GESTAO,
  administrador: [...GESTAO, 'usuarios.gerenciar', 'configuracoes.editar'],
}

export const USUARIOS_DE_TESTE = {
  funcionario: { nivel_rotulo: 'Funcionário', tela_inicial: 'inicio' },
  gerente: { nivel_rotulo: 'Gerente', tela_inicial: 'painel' },
  administrador: { nivel_rotulo: 'Administrador', tela_inicial: 'painel' },
}
