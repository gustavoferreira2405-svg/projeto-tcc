export const MARCA = 'GPROD'
export const VERSAO = 1
export const RECEBIMENTO = 'recebimento'
export const LOTE = 'lote'
export const TAMANHO_MAXIMO = 200

const PREFIXO_DO_RECEBIMENTO = 'ENT'
const SEPARADORES = /[\p{White_Space}\p{Pd}]+/gu
const PADRAO = new RegExp(`^(?:${MARCA}${VERSAO}:([1-9]\\d{0,9}):)?([A-Z]{3})(\\d{8})(\\d{3})$`)

export function interpretar(texto) {
  const limpo = String(texto ?? '')
    .replace(SEPARADORES, '')
    .replace(/[a-z]/g, (letra) => letra.toUpperCase())
  const partes = PADRAO.exec(limpo)

  if (!partes) return null

  return {
    empresa_id: partes[1] === undefined ? null : Number(partes[1]),
    codigo: `${partes[2]}-${partes[3]}-${partes[4]}`,
    tipo: partes[2] === PREFIXO_DO_RECEBIMENTO ? RECEBIMENTO : LOTE,
  }
}
