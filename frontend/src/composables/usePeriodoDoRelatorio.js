const doisDigitos = (numero) => String(numero).padStart(2, '0')

const paraIso = (data) => `${data.getFullYear()}-${doisDigitos(data.getMonth() + 1)}-${doisDigitos(data.getDate())}`

/**
 * As datas de cada período a partir de hoje (AAAA-MM-DD). A semana começa na
 * segunda-feira; "Este mês" e "Esta semana" vão até hoje. "Outro período" não tem
 * datas prontas e devolve null.
 */
export function intervaloDoPeriodo(periodo, hoje) {
  const [ano, mes, dia] = hoje.split('-').map(Number)
  const data = new Date(ano, mes - 1, dia)

  switch (periodo) {
    case 'hoje':
      return { data_inicio: hoje, data_fim: hoje }
    case 'semana':
      return { data_inicio: paraIso(new Date(ano, mes - 1, dia - ((data.getDay() + 6) % 7))), data_fim: hoje }
    case 'mes':
      return { data_inicio: paraIso(new Date(ano, mes - 1, 1)), data_fim: hoje }
    case 'mes_passado':
      return { data_inicio: paraIso(new Date(ano, mes - 2, 1)), data_fim: paraIso(new Date(ano, mes - 1, 0)) }
    default:
      return null
  }
}
