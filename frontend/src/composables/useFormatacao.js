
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
  const somenteData = /^\d{4}-\d{2}-\d{2}$/.test(valor)
  const objeto = somenteData
    ? new Date(...valor.split('-').map((p, i) => (i === 1 ? Number(p) - 1 : Number(p))))
    : new Date(valor)

  return Number.isNaN(objeto.getTime()) ? vazio : data.format(objeto)
}

export function plural(quantidade, singular, pluralizado) {
  return `${quantidade} ${Number(quantidade) === 1 ? singular : pluralizado}`
}

export function formatarPrazo(dias, curto = false) {
  if (dias < 0) {
    if (curto) return 'vencido'
    const passados = Math.abs(dias)
    return `vencido há ${plural(passados, 'dia', 'dias')}`
  }
  if (dias === 0) return 'vence hoje'
  if (dias === 1) return 'vence amanhã'
  return `vence em ${dias} dias`
}

export function descreverPeriodo(inicio, fim) {
  if (inicio && fim) return `de ${formatarData(inicio)} a ${formatarData(fim)}`
  if (inicio) return `a partir de ${formatarData(inicio)}`
  if (fim) return `até ${formatarData(fim)}`
  return 'todo o histórico'
}

export function useFormatacao() {
  return {
    formatarMoeda,
    formatarQuantidade,
    formatarPercentual,
    formatarData,
    formatarPrazo,
    plural,
    descreverPeriodo,
  }
}
