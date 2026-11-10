export const ROTULOS_DE_ACAO = {
  login: 'Entrou no sistema',
  login_falhou: 'Não conseguiu entrar',
  logout: 'Saiu do sistema',
  criou: 'Criou',
  atualizou: 'Alterou',
  excluiu: 'Excluiu',
}

export const ROTULOS_DE_ENTIDADE = {
  Cliente: 'Cliente',
  Empresa: 'Empresa',
  Expedicao: 'Expedição',
  Fornecedor: 'Fornecedor',
  Lote: 'Lote de produção',
  MateriaPrima: 'Matéria-prima',
  Produto: 'Produto',
  Recebimento: 'Recebimento',
  User: 'Usuário',
}

export const ACOES_DE_ACESSO = ['login', 'login_falhou', 'logout']

export const ACOES_COM_VALORES = ['criou', 'login_falhou']

export function rotuloDaAcao(acao) {
  return ROTULOS_DE_ACAO[acao] ?? acao
}

export function rotuloDaEntidade(entidade) {
  return ROTULOS_DE_ENTIDADE[entidade] ?? entidade
}
