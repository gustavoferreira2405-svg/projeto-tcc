export const FUSO = 'America/Sao_Paulo'

const formatoDeData = new Intl.DateTimeFormat('en-CA', {
  timeZone: FUSO,
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
})

export function dataNoFuso(instante) {
  const partes = Object.fromEntries(formatoDeData.formatToParts(instante).map(({ type, value }) => [type, value]))
  return `${partes.year}-${partes.month}-${partes.day}`
}

export function hoje() {
  return dataNoFuso(new Date())
}

function emDias(data) {
  const [ano, mes, dia] = data.slice(0, 10).split('-').map(Number)
  return Date.UTC(ano, mes - 1, dia) / 86400000
}

export function diasAte(data) {
  return data ? Math.round(emDias(data) - emDias(hoje())) : null
}

function comDeslocamentoDeAnos(anos) {
  const [ano, mes, dia] = hoje().split('-').map(Number)
  return new Date(Date.UTC(ano + anos, mes - 1, dia)).toISOString().slice(0, 10)
}

export const LIMITES = {
  QUANTIDADE_MAXIMA: 999999.9999,
  QUANTIDADE_MINIMA: 0.0001,
  VALOR_MAXIMO: 999999.9999,

  NOME: 150,
  TEXTO_LONGO: 2000,
  PROCEDENCIA: 200,
  NUMERO_LOTE: 60,
  DOCUMENTO: 20,
  DOCUMENTO_FISCAL: 60,
  BUSCA: 100,
  EMAIL: 255,
  SENHA_MINIMA: 8,

  get DATA_MINIMA() {
    return comDeslocamentoDeAnos(-5)
  },
  get DATA_MAXIMA() {
    return comDeslocamentoDeAnos(20)
  },
  get HOJE() {
    return hoje()
  },
}

export default LIMITES
