const PESOS_PRIMEIRO = [5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]
const PESOS_SEGUNDO = [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]

export function limparCnpj(valor) {
  return String(valor ?? '')
    .replace(/[^0-9A-Za-z]/g, '')
    .toUpperCase()
}

function digitoCnpj(base, pesos) {
  const soma = [...base].reduce((total, caractere, i) => total + (caractere.charCodeAt(0) - 48) * pesos[i], 0)
  const resto = soma % 11
  return resto < 2 ? 0 : 11 - resto
}

export function cnpjValido(valor) {
  const cnpj = limparCnpj(valor)
  if (!/^[0-9A-Z]{12}[0-9]{2}$/.test(cnpj)) return false
  if (/^(.)\1{13}$/.test(cnpj)) return false

  const base = cnpj.slice(0, 12)
  const primeiro = digitoCnpj(base, PESOS_PRIMEIRO)
  const segundo = digitoCnpj(base + primeiro, PESOS_SEGUNDO)

  return cnpj.slice(12) === `${primeiro}${segundo}`
}

function mascararCnpj(valor) {
  const c = limparCnpj(valor).slice(0, 14)
  let saida = c.slice(0, 2)
  if (c.length > 2) saida += `.${c.slice(2, 5)}`
  if (c.length > 5) saida += `.${c.slice(5, 8)}`
  if (c.length > 8) saida += `/${c.slice(8, 12)}`
  if (c.length > 12) saida += `-${c.slice(12, 14)}`
  return saida
}

function mascararCep(valor) {
  const d = String(valor ?? '').replace(/\D/g, '').slice(0, 8)
  return d.length > 5 ? `${d.slice(0, 5)}-${d.slice(5)}` : d
}

function mascararTelefone(valor) {
  const d = String(valor ?? '').replace(/\D/g, '').slice(0, 11)
  if (d.length <= 2) return d.length ? `(${d}` : ''
  if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`
  if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`
  return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
}

const MASCARAS = {
  cnpj: mascararCnpj,
  cep: mascararCep,
  telefone: mascararTelefone,
}

export function aplicarMascara(tipo, valor) {
  const mascara = MASCARAS[tipo]
  return mascara ? mascara(valor) : valor
}
