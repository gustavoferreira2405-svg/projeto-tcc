import { normalizarBusca, palavrasDaBusca, trechosDestacados } from '../composables/useBusca.js'
import { trechosDoTexto } from './texto.js'

export const SUGESTOES_DE_BUSCA = ['lote', 'etiqueta', 'senha']

const TAMANHO_DO_TRECHO = 160
const ANTES_DO_DESTAQUE = 40

const semMarcas = (texto) =>
  trechosDoTexto(texto)
    .map((trecho) => trecho.texto)
    .join('')

export function textosDoCorpo(topico) {
  return [
    ...(topico.paragrafos ?? []),
    topico.objetivo,
    ...(topico.passos ?? []),
    ...[].concat(topico.resposta ?? []),
    topico.definicao,
  ]
    .filter(Boolean)
    .map(semMarcas)
}

function textoDeBusca(topico) {
  return normalizarBusca([topico.titulo, ...textosDoCorpo(topico), ...(topico.palavras ?? [])].join(' '))
}

export function buscarTopicos(topicos, termo) {
  const palavras = palavrasDaBusca(termo)
  if (!palavras.length) return topicos
  return topicos.filter((topico) => {
    const texto = textoDeBusca(topico)
    return palavras.every((palavra) => texto.includes(palavra))
  })
}

function encurtar(frase, termo) {
  if (frase.length <= TAMANHO_DO_TRECHO) return frase

  let posicao = 0
  for (const trecho of trechosDestacados(frase, termo)) {
    if (trecho.destaque) break
    posicao += trecho.texto.length
  }

  let inicio = Math.max(0, posicao - ANTES_DO_DESTAQUE)
  if (inicio > 0) inicio = frase.indexOf(' ', inicio) + 1 || inicio
  let fim = Math.min(frase.length, inicio + TAMANHO_DO_TRECHO)
  if (fim < frase.length) {
    const espaco = frase.lastIndexOf(' ', fim)
    if (espaco > inicio) fim = espaco
  }

  return `${inicio > 0 ? '…' : ''}${frase.slice(inicio, fim)}${fim < frase.length ? '…' : ''}`
}

export function trechoDoTopico(topico, termo) {
  const palavras = palavrasDaBusca(termo)
  if (!palavras.length) return ''

  const titulo = normalizarBusca(topico.titulo)
  if (palavras.every((palavra) => titulo.includes(palavra))) return ''

  let melhor = ''
  let maior = 0
  for (const frase of textosDoCorpo(topico).flatMap((texto) => texto.split(/(?<=[.!?])\s+/))) {
    const normalizada = normalizarBusca(frase)
    const achadas = palavras.filter((palavra) => normalizada.includes(palavra)).length
    if (achadas > maior) {
      melhor = frase
      maior = achadas
    }
  }

  return maior ? encurtar(melhor, termo) : ''
}
