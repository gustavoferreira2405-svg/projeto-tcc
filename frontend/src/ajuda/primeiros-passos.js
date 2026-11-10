export const PRIMEIROS_PASSOS = [
  {
    id: 'o-que-o-sistema-faz',
    titulo: 'O que o sistema faz',
    permissao: null,
    palavras: ['sistema', 'para que serve', 'começar', 'visão geral', 'celular', 'menu'],
    paragrafos: [
      'O sistema guarda o que acontece na produção: a matéria-prima que chega, o que é produzido com ela e para qual cliente vai cada lote.',
      'Com isso, ele mostra o estoque, avisa o que está para vencer ou acabar e diz de onde veio e para onde foi cada lote. Num recall, a rastreabilidade mostra quais clientes avisar.',
      {
        permissao: 'custos.ver',
        texto: 'Ele também calcula quanto custou a matéria-prima de cada lote, pelo preço pago em cada recebimento.',
      },
      'Funciona do mesmo jeito no computador e no celular. No celular, o menu completo fica em *Mais*, na barra de baixo.',
    ],
    relacionados: ['tres-registros', 'niveis-de-acesso'],
  },
  {
    id: 'tres-registros',
    titulo: 'Os três registros: recebimento, lote e expedição',
    permissao: null,
    palavras: ['registro', 'lançar', 'lançamento', 'ordem', 'entrada', 'saída', 'produção'],
    paragrafos: [
      'Tudo o que o sistema mostra sai de três registros, feitos na ordem em que as coisas acontecem. Os três ficam no botão *Lançar*.',
      'O *Recebimento* diz qual matéria-prima chegou, de qual fornecedor e com qual lote. O *Lote de produção* diz o que foi produzido e quanto foi usado de cada recebimento. A *Expedição* diz para qual cliente saiu cada lote.',
      'Com esses registros, o sistema calcula sozinho o estoque e a rastreabilidade, de onde veio e para onde foi cada lote. Nenhum saldo é digitado: para corrigir um saldo, corrija o registro que deu origem a ele.',
      {
        permissao: 'custos.ver',
        texto: 'O custo de matéria-prima de cada lote também sai daí: a quantidade usada de cada recebimento vezes o preço pago nele.',
      },
      {
        permissao: 'painel.ver',
        texto: 'O *Painel* junta os números dos lotes por período, como o volume produzido, o rendimento e o desperdício.',
      },
      {
        semPermissao: ['custos.ver', 'painel.ver'],
        texto: 'O custo de matéria-prima e o painel com os números da produção também saem desses registros, mas não aparecem para o seu nível de acesso.',
      },
    ],
    relacionados: ['registrar-recebimento', 'registrar-lote', 'registrar-expedicao', 'niveis-de-acesso', 'valores-em-dinheiro'],
  },
  {
    id: 'niveis-de-acesso',
    titulo: 'O que cada nível pode fazer',
    permissao: null,
    palavras: ['nível', 'acesso', 'permissão', 'funcionário', 'gerente', 'administrador', 'não aparece', 'primeira tela'],
    paragrafos: [
      'Cada pessoa entra com o próprio e-mail e senha, e o nível de acesso vem da conta dela. É o nível que decide o que aparece no menu, nos botões e nesta central.',
    ],
    especial: 'niveis',
    relacionados: [
      'valores-em-dinheiro',
      'por-que-nao-vejo-o-painel',
      'por-que-nao-consigo-excluir',
      'por-que-nao-vejo-usuarios',
      'corrigir-registro-de-ontem',
      'gerenciar-usuarios',
    ],
  },
  {
    id: 'conta-nova',
    titulo: 'Conta nova: os primeiros cadastros',
    permissao: 'cadastros.gerenciar',
    palavras: ['começar', 'conta nova', 'primeiro acesso', 'cadastro inicial', 'configurar', 'primeiros passos'],
    paragrafos: [
      'Antes do primeiro registro, as listas de escolha precisam ter o que a agroindústria usa. Enquanto a conta não tem nenhum lote, o *Painel* mostra o quadro *Primeiros passos*, com estes mesmos passos, e leva à tela de cada um.',
    ],
    passos: [
      'Em *Produtos*, cadastre o que a agroindústria fabrica, como a polpa de manga.',
      'Em *Matérias-primas*, cadastre a fruta, os insumos e a embalagem que entram na produção.',
      'Em *Fornecedores*, cadastre de quem vem a matéria-prima.',
      'Registre o primeiro recebimento: use o botão *Lançar* e escolha *Recebimento*.',
      'Registre o primeiro lote de produção, em *Lançar* e *Lote de produção*.',
      'Cadastre os clientes em *Clientes* e registre a primeira expedição, em *Lançar* e *Expedição*.',
    ],
    tela: 'painel',
    relacionados: ['cadastrar', 'registrar-recebimento', 'registrar-lote', 'registrar-expedicao'],
  },
]
