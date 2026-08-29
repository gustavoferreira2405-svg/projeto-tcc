/**
 * Formatação de números, moeda e datas no padrão brasileiro.
 *
 * A API devolve decimais como string para não perder precisão no JavaScript
 * (um custo de 1234.56 vira 1234.5600000000001 se passar por float). Aqui a
 * conversão acontece só na hora de exibir.
 */

const moeda = new Intl.NumberFormat('pt-BR', {
  style: 'currency',
  currency: 'BRL',
})

const data = new Intl.DateTimeFormat('pt-BR', {
  day: '2-digit',
  month: '2-digit',
  year: 'numeric',
})

function paraNumero(valor) {
  if (valor === null || valor === undefined || valor === '') return null
  const numero = Number(valor)
  return Number.isFinite(numero) ? numero : null
}

export function formatarMoeda(valor, vazio = '—') {
  const numero = paraNumero(valor)
  return numero === null ? vazio : moeda.format(numero)
}

/** Quantidades: até 3 casas, sem zeros à direita desnecessários. */
export function formatarQuantidade(valor, unidade = '', vazio = '—') {
  const numero = paraNumero(valor)
  if (numero === null) return vazio

  const texto = new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  }).format(numero)

  return unidade ? `${texto} ${unidade}` : texto
}

export function formatarPercentual(valor, vazio = '—') {
  const numero = paraNumero(valor)
  if (numero === null) return vazio

  return `${new Intl.NumberFormat('pt-BR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  }).format(numero)}%`
}

export function formatarData(valor, vazio = '—') {
  if (!valor) return vazio
  // Datas puras (AAAA-MM-DD) seriam lidas como UTC e voltariam um dia
  // quando exibidas no fuso do Brasil. Montar a data local evita isso.
  const somenteData = /^\d{4}-\d{2}-\d{2}$/.test(valor)
  const objeto = somenteData
    ? new Date(...valor.split('-').map((p, i) => (i === 1 ? Number(p) - 1 : Number(p))))
    : new Date(valor)

  return Number.isNaN(objeto.getTime()) ? vazio : data.format(objeto)
}

export function useFormatacao() {
  return { formatarMoeda, formatarQuantidade, formatarPercentual, formatarData }
}
