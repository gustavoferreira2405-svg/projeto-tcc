export const NIVEIS_DA_TABELA = ['Funcionário', 'Gerente', 'Administrador']

export const ACOES_DOS_NIVEIS = [
  {
    acao: 'Registrar recebimentos, lotes e expedições',
    formas: [
      {
        precisa: ['entradas.registrar', 'lotes.registrar', 'saidas.registrar'],
        voce: 'Registrar recebimentos, lotes de produção e expedições, e importar a nota fiscal.',
      },
    ],
    niveis: ['Sim', 'Sim', 'Sim'],
  },
  {
    acao: 'Imprimir e ler etiquetas',
    formas: [{ precisa: ['etiquetas.imprimir', 'etiquetas.ler'], voce: 'Imprimir e ler as etiquetas com QR Code.' }],
    niveis: ['Sim', 'Sim', 'Sim'],
  },
  {
    acao: 'Consultar o estoque e a rastreabilidade',
    formas: [
      {
        precisa: ['estoque.consultar', 'rastreabilidade.consultar'],
        voce: 'Consultar o estoque e a rastreabilidade de cada lote.',
      },
    ],
    niveis: ['Sim', 'Sim', 'Sim'],
  },
  {
    acao: 'Corrigir registros',
    formas: [
      {
        precisa: ['entradas.corrigir', 'lotes.corrigir', 'saidas.corrigir'],
        celula: 'Todos',
        voce: 'Corrigir qualquer recebimento, lote ou expedição.',
      },
      {
        precisa: ['entradas.corrigir_proprios', 'lotes.corrigir_proprios', 'saidas.corrigir_proprios'],
        celula: 'Só os seus, do dia',
        voce: 'Corrigir o que você registrou hoje, enquanto ainda não foi usado na etapa seguinte.',
      },
    ],
    niveis: ['Só os seus, do dia', 'Todos', 'Todos'],
  },
  {
    acao: 'Excluir registros',
    formas: [
      {
        precisa: ['entradas.excluir', 'lotes.excluir', 'saidas.excluir'],
        voce: 'Excluir um recebimento, um lote ou uma expedição registrado por engano.',
      },
    ],
    niveis: ['Não', 'Sim', 'Sim'],
  },
  {
    acao: 'Ver custos e preços',
    formas: [{ precisa: ['custos.ver'], voce: 'Ver o custo de matéria-prima e os preços pagos nos recebimentos.' }],
    niveis: ['Não', 'Sim', 'Sim'],
  },
  {
    acao: 'Ver o Painel e exportar relatórios',
    formas: [{ precisa: ['painel.ver', 'relatorios.ver'], voce: 'Ver o Painel e exportar os relatórios.' }],
    niveis: ['Não', 'Sim', 'Sim'],
  },
  {
    acao: 'Cadastrar produtos, matérias-primas, fornecedores e clientes',
    formas: [
      {
        precisa: ['cadastros.gerenciar'],
        voce: 'Cadastrar e alterar produtos, matérias-primas, fornecedores e clientes.',
      },
    ],
    niveis: ['Não', 'Sim', 'Sim'],
  },
  {
    acao: 'Consultar a auditoria',
    formas: [{ precisa: ['auditoria.ver'], voce: 'Consultar a auditoria, que mostra quem fez o quê e quando.' }],
    niveis: ['Não', 'Sim', 'Sim'],
  },
  {
    acao: 'Gerenciar usuários',
    formas: [
      {
        precisa: ['usuarios.gerenciar'],
        voce: 'Criar usuários, mudar o nível de acesso e desativar quem não deve mais entrar.',
      },
    ],
    niveis: ['Não', 'Não', 'Sim'],
  },
  {
    acao: 'Editar os dados da empresa',
    formas: [{ precisa: ['configuracoes.editar'], voce: 'Editar os dados da empresa.' }],
    niveis: ['Não', 'Não', 'Sim'],
  },
  {
    acao: 'Primeira tela ao entrar',
    formas: [{ precisa: ['painel.ver'], celula: 'Painel' }],
    senao: 'Início',
    niveis: ['Início', 'Painel', 'Painel'],
  },
]

export function formaPermitida(linha, pode) {
  return linha.formas.find((forma) => forma.precisa.every((permissao) => pode(permissao))) ?? null
}

export function celulaDaForma(linha, forma) {
  if (!forma) return linha.senao ?? 'Não'
  return forma.celula ?? 'Sim'
}

export function oQueVocePodeFazer(pode) {
  return ACOES_DOS_NIVEIS.map((linha) => formaPermitida(linha, pode)?.voce).filter(Boolean)
}
