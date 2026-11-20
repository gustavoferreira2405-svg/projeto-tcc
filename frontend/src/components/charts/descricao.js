export function descreverSerie({ titulo, rotulos, dados, formatador, aviso = '', complementos = [] }) {
  const pares = rotulos
    .map((rotulo, i) => ({ rotulo, valor: dados[i] }))
    .filter((par) => par.valor !== null && par.valor !== undefined)
    .map((par) => ({ ...par, valor: Number(par.valor) }))

  if (!pares.length) return `${titulo}: sem dados no período.`

  const maior = pares.reduce((a, b) => (b.valor > a.valor ? b : a))
  const menor = pares.reduce((a, b) => (b.valor < a.valor ? b : a))
  const quantidade = pares.length === 1 ? '1 valor' : `${pares.length} valores`

  return [
    `${titulo}, ${quantidade}.`,
    aviso ? `${aviso}.` : '',
    `Maior: ${formatador(maior.valor)} em ${maior.rotulo}.`,
    `Menor: ${formatador(menor.valor)} em ${menor.rotulo}.`,
    ...complementos,
    'Os números estão na tabela logo abaixo do gráfico.',
  ]
    .filter(Boolean)
    .join(' ')
}
