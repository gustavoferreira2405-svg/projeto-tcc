
const hoje = new Date()

function comDeslocamentoDeAnos(anos) {
  const data = new Date(hoje.getFullYear() + anos, hoje.getMonth(), hoje.getDate())
  const mes = String(data.getMonth() + 1).padStart(2, '0')
  const dia = String(data.getDate()).padStart(2, '0')
  return `${data.getFullYear()}-${mes}-${dia}`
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

  DATA_MINIMA: comDeslocamentoDeAnos(-5),
  DATA_MAXIMA: comDeslocamentoDeAnos(20),
  HOJE: comDeslocamentoDeAnos(0),
}

export default LIMITES
