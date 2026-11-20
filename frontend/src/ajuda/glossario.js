export const GLOSSARIO = [
  {
    id: 'alerta',
    titulo: 'Alerta',
    permissao: 'estoque.consultar',
    palavras: ['aviso', 'sino', 'repor', 'vencendo', 'atenção'],
    definicao:
      'Aviso do estoque sobre o que precisa de atenção: matéria-prima para repor, lote para usar ou expedir logo e lote vencido para descartar. Aparece no *Estoque* e no número do sino, no alto da tela.',
    relacionados: ['alertas-e-prazo', 'consultar-estoque'],
  },
  {
    id: 'codigo-do-lote',
    titulo: 'Código do lote',
    permissao: 'lotes.consultar',
    palavras: ['código', 'número do lote', 'lote de produção'],
    definicao:
      'O código que o sistema dá a cada lote de produção ao registrá-lo, como PAC-20260617-001: letras do produto, a data de fabricação e a ordem do lote no dia. Ele vai na etiqueta do lote e não muda, nem quando o lote é corrigido.',
    relacionados: ['lote-de-producao', 'etiqueta', 'rastrear-lote'],
  },
  {
    id: 'codigo-do-recebimento',
    titulo: 'Código do recebimento',
    permissao: 'entradas.consultar',
    palavras: ['código', 'ENT', 'recebimento'],
    definicao:
      'O código que o sistema dá a cada recebimento ao salvá-lo, como ENT-20260912-003: ENT, a data do recebimento e a ordem no dia. Ele vai na etiqueta e nunca muda, nem quando o recebimento é corrigido.',
    relacionados: ['recebimento', 'lote-do-fornecedor', 'etiqueta'],
  },
  {
    id: 'custo-de-materia-prima',
    titulo: 'Custo de matéria-prima',
    permissao: 'custos.ver',
    palavras: ['custo', 'preço', 'valor', 'gasto'],
    definicao:
      'Quanto custou a matéria-prima de um lote: a quantidade usada de cada recebimento vezes o preço pago nele, somando todas as linhas. Não inclui mão de obra, energia nem outras despesas.',
    relacionados: ['consultar-custo', 'custo-mao-de-obra'],
  },
  {
    id: 'desperdicio',
    titulo: 'Desperdício',
    permissao: 'lotes.consultar',
    palavras: ['perda', 'sobra', 'porcentagem'],
    definicao:
      'A parte da matéria-prima principal que não virou produto, em porcentagem. É o que falta para o rendimento chegar a 100%.',
    relacionados: ['rendimento', 'materia-prima-principal'],
  },
  {
    id: 'etiqueta',
    titulo: 'Etiqueta',
    permissao: 'etiquetas.imprimir',
    palavras: ['adesiva', 'imprimir', 'código', 'QR Code'],
    definicao:
      'A etiqueta adesiva que o sistema imprime com o código e o QR Code de um recebimento ou de um lote. A do recebimento vai no palete, na pilha ou na caixa da matéria-prima, e a do lote, nas caixas do produto pronto.',
    relacionados: ['imprimir-etiquetas', 'ler-etiqueta', 'qr-code'],
  },
  {
    id: 'expedicao',
    titulo: 'Expedição',
    permissao: 'saidas.consultar',
    palavras: ['saída', 'entrega', 'cliente', 'venda'],
    definicao:
      'O registro da saída de produto pronto para um cliente: quais lotes saíram, quanto de cada um e em que data. É o último dos três registros, e é por ele que, num recall, se sabe quem avisar.',
    relacionados: ['registrar-expedicao', 'rastreabilidade-de-destino'],
  },
  {
    id: 'lote-de-producao',
    titulo: 'Lote de produção',
    permissao: 'lotes.consultar',
    palavras: ['lote', 'produção', 'fabricação'],
    definicao:
      'O registro de uma produção: o que foi produzido, quanto, em que data e com quais recebimentos de matéria-prima. Cada lote ganha um código, e é por ele que se chega à origem e ao destino do produto.',
    relacionados: ['registrar-lote', 'codigo-do-lote', 'rastrear-lote'],
  },
  {
    id: 'lote-do-fornecedor',
    titulo: 'Lote do fornecedor',
    permissao: 'entradas.consultar',
    palavras: ['número do lote', 'lote de origem', 'embalagem', 'fornecedor'],
    definicao:
      'O número do lote que vem na nota ou na embalagem da matéria-prima, dado pelo fornecedor. É diferente do código do recebimento, que é do sistema, e serve para achar a compra num recall.',
    relacionados: ['codigo-do-recebimento', 'fazer-recall'],
  },
  {
    id: 'materia-prima-principal',
    titulo: 'Matéria-prima principal',
    permissao: 'lotes.registrar',
    palavras: ['principal', 'fruta', 'base do rendimento'],
    definicao:
      'A matéria-prima que dá nome ao produto, como a manga na polpa de manga. No registro do lote, uma das linhas dela fica marcada como *Principal*, e o rendimento é calculado sobre tudo o que o lote usou dessa matéria-prima, mesmo que tenha vindo de mais de um recebimento.',
    relacionados: ['rendimento', 'rendimento-principal', 'registrar-lote'],
  },
  {
    id: 'nf-e',
    titulo: 'NF-e',
    permissao: 'entradas.registrar',
    palavras: ['nota', 'nota fiscal', 'XML', 'NFe', 'DANFE'],
    definicao:
      'A nota fiscal eletrônica. O arquivo XML dela, que o fornecedor manda junto com o PDF, pode ser importado para registrar os recebimentos de uma vez.',
    relacionados: ['importar-nota-fiscal', 'nota-nao-aceita'],
  },
  {
    id: 'produto-em-destaque',
    titulo: 'Produto em destaque',
    permissao: 'painel.ver',
    palavras: ['destaque', 'destacar', 'principal', 'painel', 'gráfico'],
    definicao:
      'Produto marcado com *Destacar no painel* no cadastro, que entra primeiro nos gráficos do *Painel*. Cabem 10 por empresa, os 10 lugares do gráfico, e inativar o produto tira o destaque.',
    relacionados: ['escolher-produtos-do-painel', 'produtos-em-outros'],
  },
  {
    id: 'qr-code',
    titulo: 'QR Code',
    permissao: 'etiquetas.ler',
    palavras: ['código', 'câmera', 'ler', 'etiqueta'],
    definicao:
      'O quadrado de pontos impresso na etiqueta, que a câmera lê. Ele guarda só o número da empresa e o código do registro, sem preço, quantidade, cliente nem endereço de internet.',
    relacionados: ['ler-etiqueta', 'etiqueta', 'qr-code-nao-leu'],
  },
  {
    id: 'rastreabilidade-de-destino',
    titulo: 'Rastreabilidade de destino',
    permissao: 'rastreabilidade.consultar',
    palavras: ['destino', 'cliente', 'para onde foi'],
    definicao:
      'Saber para quais clientes foi cada lote e quais lotes usaram uma matéria-prima. É o que mostram o *Destino* da consulta por lote e a aba *Recall por matéria-prima*.',
    relacionados: ['fazer-recall', 'rastrear-lote', 'recall'],
  },
  {
    id: 'rastreabilidade-de-origem',
    titulo: 'Rastreabilidade de origem',
    permissao: 'rastreabilidade.consultar',
    palavras: ['origem', 'fornecedor', 'de onde veio'],
    definicao:
      'Saber de quais recebimentos, fornecedores e notas veio a matéria-prima de um lote. É o que mostra a *Origem* da consulta *Por lote de produção*.',
    relacionados: ['rastrear-lote', 'lote-do-fornecedor'],
  },
  {
    id: 'recall',
    titulo: 'Recall',
    permissao: 'rastreabilidade.consultar',
    palavras: ['recolhimento', 'recolher', 'problema', 'contaminação'],
    definicao:
      'O recolhimento de um produto que já saiu, quando se descobre um problema, por exemplo numa matéria-prima. A rastreabilidade mostra quais lotes e quais clientes foram atingidos.',
    relacionados: ['fazer-recall', 'rastreabilidade-de-destino'],
  },
  {
    id: 'recebimento',
    titulo: 'Recebimento',
    permissao: 'entradas.consultar',
    palavras: ['entrada', 'chegada', 'compra', 'matéria-prima'],
    definicao:
      'O registro da chegada de uma matéria-prima: o que chegou, de qual fornecedor, com qual lote e quanto. É o primeiro dos três registros, e cada lote do fornecedor vira um recebimento.',
    relacionados: ['registrar-recebimento', 'codigo-do-recebimento', 'lote-do-fornecedor'],
  },
  {
    id: 'rendimento',
    titulo: 'Rendimento',
    permissao: 'lotes.consultar',
    palavras: ['aproveitamento', 'porcentagem', 'perda'],
    definicao:
      'Quanto da matéria-prima principal virou produto, em porcentagem. É a quantidade produzida dividida por tudo o que o lote usou da matéria-prima principal, e o desperdício é o que falta para chegar a 100%.',
    relacionados: ['materia-prima-principal', 'desperdicio', 'rendimento-principal'],
  },
  {
    id: 'saldo',
    titulo: 'Saldo',
    permissao: 'estoque.consultar',
    palavras: ['estoque', 'quanto tem', 'sobra', 'resta'],
    definicao:
      'O que ainda resta. No recebimento, é o que foi recebido menos o que os lotes usaram; no lote de produção, é o que foi produzido menos o que foi expedido.',
    relacionados: ['consultar-estoque', 'materia-prima-fora-da-lista', 'lote-fora-da-expedicao'],
  },
  {
    id: 'validade',
    titulo: 'Validade',
    permissao: 'estoque.consultar',
    palavras: ['vencimento', 'vencido', 'vence', 'prazo'],
    definicao:
      'A data até a qual a matéria-prima ou o produto pode ser usado. Matéria-prima vencida não entra em lote novo, produto vencido não pode ser expedido, e o estoque avisa antes de vencer.',
    relacionados: ['alertas-e-prazo', 'materia-prima-fora-da-lista', 'lote-fora-da-expedicao'],
  },
]
