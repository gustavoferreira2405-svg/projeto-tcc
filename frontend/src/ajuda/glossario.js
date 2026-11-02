export const GLOSSARIO = [
  {
    id: 'alerta',
    titulo: 'Alerta',
    permissao: 'estoque.consultar',
  },
  {
    id: 'codigo-do-lote',
    titulo: 'Código do lote',
    permissao: 'lotes.consultar',
  },
  {
    id: 'codigo-do-recebimento',
    titulo: 'Código do recebimento',
    permissao: 'entradas.consultar',
  },
  {
    id: 'custo-de-materia-prima',
    titulo: 'Custo de matéria-prima',
    permissao: 'custos.ver',
  },
  {
    id: 'desperdicio',
    titulo: 'Desperdício',
    permissao: 'lotes.consultar',
  },
  {
    id: 'etiqueta',
    titulo: 'Etiqueta',
    permissao: 'etiquetas.imprimir',
  },
  {
    id: 'expedicao',
    titulo: 'Expedição',
    permissao: 'saidas.consultar',
  },
  {
    id: 'lote-de-producao',
    titulo: 'Lote de produção',
    permissao: 'lotes.consultar',
  },
  {
    id: 'lote-do-fornecedor',
    titulo: 'Lote do fornecedor',
    permissao: 'entradas.consultar',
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
  },
  {
    id: 'qr-code',
    titulo: 'QR Code',
    permissao: 'etiquetas.ler',
  },
  {
    id: 'rastreabilidade-de-destino',
    titulo: 'Rastreabilidade de destino',
    permissao: 'rastreabilidade.consultar',
  },
  {
    id: 'rastreabilidade-de-origem',
    titulo: 'Rastreabilidade de origem',
    permissao: 'rastreabilidade.consultar',
  },
  {
    id: 'recall',
    titulo: 'Recall',
    permissao: 'rastreabilidade.consultar',
  },
  {
    id: 'recebimento',
    titulo: 'Recebimento',
    permissao: 'entradas.consultar',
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
  },
  {
    id: 'validade',
    titulo: 'Validade',
    permissao: 'estoque.consultar',
  },
]
