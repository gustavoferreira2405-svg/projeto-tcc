export const GRUPOS_DE_NAVEGACAO = [
  {
    id: 'operacao',
    titulo: 'Operação',
    itens: [
      { rotulo: 'Início', rota: 'inicio', icone: 'inicio', permissao: 'inicio.ver' },
      { rotulo: 'Recebimentos', rota: 'recebimentos', icone: 'recebimentos', permissao: 'entradas.consultar' },
      { rotulo: 'Lotes de produção', rotuloCurto: 'Lotes', rota: 'lotes', icone: 'lotes', permissao: 'lotes.consultar' },
      { rotulo: 'Expedições', rota: 'expedicoes', icone: 'expedicoes', permissao: 'saidas.consultar' },
      { rotulo: 'Estoque', rota: 'estoque', icone: 'estoque', permissao: 'estoque.consultar' },
      { rotulo: 'Rastreabilidade', rota: 'rastreabilidade', icone: 'rastreabilidade', permissao: 'rastreabilidade.consultar' },
    ],
  },
  {
    id: 'gestao',
    titulo: 'Gestão',
    itens: [
      { rotulo: 'Painel', rota: 'painel', icone: 'painel', permissao: 'painel.ver' },
      { rotulo: 'Custo de matéria-prima', rota: 'custos', icone: 'custos', permissao: 'custos.ver' },
    ],
  },
  {
    id: 'cadastros',
    titulo: 'Cadastros',
    itens: [
      { rotulo: 'Produtos', rota: 'cadastros.produtos', icone: 'produtos', permissao: 'cadastros.consultar' },
      { rotulo: 'Matérias-primas', rota: 'cadastros.materias-primas', icone: 'materias-primas', permissao: 'cadastros.consultar' },
      { rotulo: 'Fornecedores', rota: 'cadastros.fornecedores', icone: 'fornecedores', permissao: 'cadastros.consultar' },
      { rotulo: 'Clientes', rota: 'cadastros.clientes', icone: 'clientes', permissao: 'cadastros.consultar' },
    ],
  },
  {
    id: 'administracao',
    titulo: 'Administração',
    itens: [
      { rotulo: 'Usuários', rota: 'admin.usuarios', icone: 'usuarios', permissao: 'usuarios.gerenciar' },
      { rotulo: 'Auditoria', rota: 'admin.auditoria', icone: 'auditoria', permissao: 'auditoria.ver' },
      { rotulo: 'Empresa', rota: 'empresa', icone: 'empresa', permissao: 'configuracoes.editar' },
    ],
  },
]

export const ITENS_DA_CONTA = [
  { rotulo: 'Minha conta', rota: 'minha-conta' },
  { rotulo: 'Dados da empresa', rota: 'empresa', ocultarCom: 'configuracoes.editar' },
  { rotulo: 'Central de ajuda', rota: 'ajuda' },
]

export const ATALHOS_DO_CELULAR = ['lotes', 'estoque']

export function gruposPermitidos(pode) {
  return GRUPOS_DE_NAVEGACAO.map((grupo) => ({
    ...grupo,
    itens: grupo.itens.filter((item) => pode(item.permissao)),
  })).filter((grupo) => grupo.itens.length > 0)
}

export function itensDaContaPermitidos(pode) {
  return ITENS_DA_CONTA.filter((item) => !item.ocultarCom || !pode(item.ocultarCom))
}

export function itemDaNavegacao(rota) {
  return GRUPOS_DE_NAVEGACAO.flatMap((grupo) => grupo.itens).find((item) => item.rota === rota) ?? null
}

export function atalhosPermitidos(pode, telaInicial) {
  return [telaInicial, ...ATALHOS_DO_CELULAR]
    .map(itemDaNavegacao)
    .filter((item) => item && pode(item.permissao))
}
