export const EM_DESTAQUE = 'em_destaque'

export const OPCOES_FIXAS_DE_PRODUTO = [
  { valor: EM_DESTAQUE, rotulo: 'Em destaque', detalhe: 'Os produtos marcados para o painel' },
]

export function parametrosDoProduto(valor) {
  if (valor === EM_DESTAQUE) return { em_destaque: 1 }
  return { produto_id: valor || undefined }
}
