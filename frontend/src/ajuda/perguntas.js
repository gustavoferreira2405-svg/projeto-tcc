export const PERGUNTAS = [
  {
    id: 'materia-prima-fora-da-lista',
    titulo: 'Por que uma matéria-prima não aparece na lista do lote?',
    permissao: 'lotes.registrar',
    tela: 'estoque',
  },
  {
    id: 'lote-fora-da-expedicao',
    titulo: 'Por que um lote não aparece na expedição?',
    permissao: 'saidas.registrar',
    tela: 'estoque',
  },
  {
    id: 'cliente-fora-da-lista',
    titulo: 'O cliente não está na lista. O que faço?',
    semPermissao: 'cadastros.gerenciar',
  },
  {
    id: 'cliente-fora-da-lista-cadastrar',
    titulo: 'O cliente não está na lista. O que faço?',
    permissao: 'cadastros.gerenciar',
    tela: 'cadastros.clientes',
  },
  {
    id: 'corrigir-registro-de-ontem',
    titulo: 'Por que não consigo corrigir o registro de ontem?',
    permissao: ['entradas.corrigir_proprios', 'lotes.corrigir_proprios', 'saidas.corrigir_proprios'],
  },
  {
    id: 'por-que-nao-consigo-excluir',
    titulo: 'Por que não consigo excluir?',
    semPermissao: 'entradas.excluir',
  },
  {
    id: 'exclusao-recusada',
    titulo: 'O sistema não deixou excluir. Por quê?',
    permissao: ['entradas.excluir', 'lotes.excluir', 'saidas.excluir'],
  },
  {
    id: 'qr-code-nao-leu',
    titulo: 'O QR Code não leu. O que fazer?',
    permissao: 'etiquetas.ler',
  },
  {
    id: 'camera-nao-abriu',
    titulo: 'A câmera não abriu',
    permissao: 'etiquetas.ler',
  },
  {
    id: 'etiqueta-nao-encontrada',
    titulo: 'Apareceu "Etiqueta não encontrada nesta empresa"',
    permissao: 'etiquetas.ler',
  },
  {
    id: 'comecar-no-meio-da-folha',
    titulo: 'Posso começar a impressão no meio da folha?',
    permissao: 'etiquetas.imprimir',
  },
  {
    id: 'imprimir-de-novo',
    titulo: 'Imprimi errado. Posso imprimir de novo?',
    permissao: 'etiquetas.imprimir',
    tela: 'recebimentos',
  },
  {
    id: 'alertas-e-prazo',
    titulo: 'O que quer dizer cada alerta e como mudar o prazo?',
    permissao: 'estoque.consultar',
    tela: 'estoque',
  },
  {
    id: 'rendimento-principal',
    titulo: 'Por que o rendimento usa só a matéria-prima principal?',
    permissao: 'lotes.consultar',
  },
  {
    id: 'custo-mao-de-obra',
    titulo: 'O custo inclui mão de obra?',
    permissao: 'custos.ver',
    tela: 'custos',
  },
  {
    id: 'valores-em-dinheiro',
    titulo: 'Por que não vejo valores em dinheiro?',
    semPermissao: 'custos.ver',
    palavras: ['custo', 'preço', 'dinheiro', 'valor', 'reais'],
    resposta:
      'Os custos aparecem só para o gerente e o administrador. Ao registrar um recebimento, você preenche o *Preço pago por unidade (R$)* com o valor da nota, mas depois o sistema não mostra esse preço nem os custos calculados a partir dele. Se digitou o preço errado ou precisa saber um custo, peça ao gerente.',
    relacionados: ['niveis-de-acesso', 'por-que-nao-vejo-o-painel', 'registrar-recebimento'],
  },
  {
    id: 'por-que-nao-vejo-o-painel',
    titulo: 'Por que não vejo o Painel?',
    semPermissao: 'painel.ver',
  },
  {
    id: 'por-que-nao-vejo-usuarios',
    titulo: 'Por que não vejo Usuários?',
    semPermissao: 'usuarios.gerenciar',
  },
  {
    id: 'entrar-de-novo',
    titulo: 'Por que o sistema pediu para entrar de novo?',
    permissao: null,
  },
  {
    id: 'esqueci-a-senha',
    titulo: 'Esqueci a senha. E agora?',
    permissao: null,
  },
  {
    id: 'nao-consigo-entrar',
    titulo: 'Não consigo entrar. O que faço?',
    permissao: null,
  },
]
