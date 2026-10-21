const MARCAS = /\p{M}/gu

function semAcento(texto) {
  return texto.normalize('NFD').replace(MARCAS, '').toLowerCase()
}

export function normalizarBusca(texto) {
  return semAcento(String(texto ?? '')).replace(/\s+/g, ' ').trim()
}

export function palavrasDaBusca(termo) {
  const normalizado = normalizarBusca(termo)
  return normalizado ? [...new Set(normalizado.split(' '))] : []
}

function mapear(texto) {
  let normalizado = ''
  const origem = []
  let posicao = 0

  for (const caractere of texto) {
    const base = semAcento(caractere)
    for (let i = 0; i < base.length; i++) origem.push(posicao)
    normalizado += base
    posicao += caractere.length
  }

  return { normalizado, origem }
}

function camposDaOpcao(opcao) {
  return [opcao.codigo, opcao.rotulo, opcao.detalhe]
    .filter((campo) => campo !== undefined && campo !== null && campo !== '')
    .map((campo) => normalizarBusca(campo))
}

export function opcaoCombina(opcao, palavras) {
  if (!palavras.length) return true
  const campos = camposDaOpcao(opcao)
  return palavras.every((palavra) => campos.some((campo) => campo.includes(palavra)))
}

function comecaPelaBusca(opcao, palavras) {
  const primeira = palavras[0]
  return [opcao.codigo, opcao.rotulo]
    .filter(Boolean)
    .some((campo) => normalizarBusca(campo).startsWith(primeira))
}

export function filtrarOpcoes(opcoes, termo, limite = Infinity) {
  const palavras = palavrasDaBusca(termo)
  const combinam = (opcoes ?? []).filter((opcao) => opcaoCombina(opcao, palavras))

  const ordenadas = palavras.length
    ? [
        ...combinam.filter((opcao) => comecaPelaBusca(opcao, palavras)),
        ...combinam.filter((opcao) => !comecaPelaBusca(opcao, palavras)),
      ]
    : combinam

  return { itens: ordenadas.slice(0, limite), total: ordenadas.length }
}

export function trechosDestacados(texto, termo) {
  const original = String(texto ?? '')
  const palavras = palavrasDaBusca(termo)
  if (!original || !palavras.length) return original ? [{ texto: original, destaque: false }] : []

  const { normalizado, origem } = mapear(original)
  const marcados = new Array(original.length).fill(false)

  for (const palavra of palavras) {
    let inicio = normalizado.indexOf(palavra)
    while (inicio !== -1) {
      const fim = inicio + palavra.length
      const de = origem[inicio]
      const ate = fim < origem.length ? origem[fim] : original.length
      for (let i = de; i < ate; i++) marcados[i] = true
      inicio = normalizado.indexOf(palavra, fim)
    }
  }

  const trechos = []
  for (let i = 0; i < original.length; i++) {
    const ultimo = trechos[trechos.length - 1]
    if (ultimo && ultimo.destaque === marcados[i]) ultimo.texto += original[i]
    else trechos.push({ texto: original[i], destaque: marcados[i] })
  }

  return trechos
}

export function textoDaOpcao(opcao) {
  if (!opcao) return ''
  if (opcao.texto) return opcao.texto
  return opcao.codigo ? `${opcao.codigo}, ${opcao.rotulo}` : String(opcao.rotulo ?? '')
}

export function opcaoPeloTexto(candidatas, digitado) {
  const procurado = normalizarBusca(digitado)
  if (!procurado) return null

  const unicas = new Map()
  for (const opcao of candidatas) {
    if (!opcao || opcao.todos) continue
    const nomes = [textoDaOpcao(opcao), opcao.rotulo, opcao.codigo].filter(Boolean).map(normalizarBusca)
    if (nomes.includes(procurado)) unicas.set(String(opcao.valor), opcao)
  }

  return unicas.size === 1 ? [...unicas.values()][0] : null
}
