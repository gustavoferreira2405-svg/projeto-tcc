export function trechosDoTexto(texto) {
  return String(texto ?? '')
    .split('*')
    .map((parte, indice) => ({ texto: parte, negrito: indice % 2 === 1 }))
    .filter((trecho) => trecho.texto)
}

export function textosEmNegrito(texto) {
  return trechosDoTexto(texto)
    .filter((trecho) => trecho.negrito)
    .map((trecho) => trecho.texto)
}
