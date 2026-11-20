import { formatarMoeda, formatarPercentual, formatarQuantidade } from '@/composables/useFormatacao'

const AGRUPAMENTOS = {
  produto: { plural: 'produtos', artigo: 'os', outros: 'Os outros', somados: 'somados', deles: 'deles' },
  lote: { plural: 'lotes', artigo: 'os', outros: 'Os outros', somados: 'somados', deles: 'deles' },
  materia_prima: { plural: 'matérias-primas', artigo: 'as', outros: 'As outras', somados: 'somadas', deles: 'delas' },
}

const NOME_CURTO_NA_MATERIA_PRIMA = {
  consumo_materia_prima: 'consumo',
  custo_materia_prima: 'custo',
}

const participacao = new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 })

const vazio = (valor) => valor === null || valor === undefined

function agrupamento(agruparPor) {
  return AGRUPAMENTOS[agruparPor] ?? AGRUPAMENTOS.produto
}

function parte(outros, campo) {
  const valor = outros.participacao_pct?.[campo]
  return vazio(valor) ? '' : `, ${participacao.format(Number(valor))}% do total`
}

function custo(outros) {
  return `${formatarMoeda(outros.custo_materia_prima)} em matéria-prima${parte(outros, 'custo_materia_prima')}`
}

function sobreASoma(outros) {
  return Number(outros.quantidade) > 1 ? `, calculado sobre a soma ${agrupamento(outros.agrupar_por).deles}` : ''
}

const FRASES = {
  volume_produzido: (o) =>
    `${formatarQuantidade(o.volume_produzido, o.unidade_medida ?? '')}${parte(o, 'volume_produzido')}`,
  consumo_materia_prima: (o) =>
    `consumo de ${formatarQuantidade(o.consumo_materia_prima, o.agrupar_por === 'materia_prima' ? (o.unidade_medida ?? '') : '')}${parte(o, 'consumo_materia_prima')}`,
  rendimento_pct: (o) => `rendimento de ${formatarPercentual(o.rendimento_pct)}${sobreASoma(o)}`,
  desperdicio_pct: (o) => `desperdício de ${formatarPercentual(o.desperdicio_pct)}${sobreASoma(o)}`,
  custo_materia_prima: custo,
  custo_unitario_medio: (o) =>
    `${formatarMoeda(o.custo_unitario_medio)} de matéria-prima por ${o.unidade_medida ?? 'unidade'}${sobreASoma(o)}`,
}

export function nomeDoAgrupamento(agruparPor) {
  return agrupamento(agruparPor).plural
}

export function avisoDoCorte(resposta) {
  if (!resposta) return ''
  const mostrados = resposta.data?.length ?? 0
  if (resposta.total_itens <= mostrados) return ''
  return `Mostrando ${mostrados} de ${resposta.total_itens} ${nomeDoAgrupamento(resposta.agrupar_por)}`
}

export function regraDoComparativo(resposta, indicador) {
  if (!avisoDoCorte(resposta)) return ''

  const grupo = agrupamento(resposta.agrupar_por)
  const mostrados = resposta.data.length

  if (resposta.agrupar_por !== 'produto') {
    const nome =
      resposta.agrupar_por === 'materia_prima'
        ? (NOME_CURTO_NA_MATERIA_PRIMA[resposta.ordenar_por] ?? indicador.toLowerCase())
        : indicador.toLowerCase()
    return `Aparecem ${grupo.artigo} ${mostrados} ${grupo.plural} de maior ${nome}. ${grupo.outros} estão ${grupo.somados} na linha de baixo.`
  }

  const ordem = `As barras vão do maior para o menor em ${indicador.toLowerCase()}, e os outros estão somados na linha de baixo.`
  const destacados = Math.min(resposta.destacados ?? 0, mostrados)

  if (destacados >= mostrados) {
    return `Aparecem os ${mostrados} produtos em destaque, marcados no cadastro. ${ordem}`
  }

  const quando = resposta.filtros?.data_inicio || resposta.filtros?.data_fim ? 'no período' : 'em todo o histórico'
  const em =
    resposta.medida === 'quantidade'
      ? `em ${resposta.unidade_da_medida}`
      : 'em reais de matéria-prima, porque os produtos têm unidades diferentes'

  if (!destacados) {
    return `Aparecem os ${mostrados} produtos que mais saíram para os clientes ${quando}, medidos ${em}. ${ordem}`
  }

  const livres = mostrados - destacados
  const emDestaque = destacados === 1 ? 'o produto em destaque' : `os ${destacados} produtos em destaque`
  const maisSairam =
    livres === 1
      ? `o que mais saiu para os clientes ${quando}, medido ${em}`
      : `os ${livres} que mais saíram para os clientes ${quando}, medidos ${em}`

  return `Os ${mostrados} lugares vão primeiro para ${emDestaque} e depois para ${maisSairam}. ${ordem}`
}

export function marcaDoItem(item) {
  if (item.sem_lote_no_periodo) return 'em destaque, sem lote no período'
  return item.destaque ? 'em destaque' : ''
}

function emLista(nomes) {
  return nomes.length > 1 ? `${nomes.slice(0, -1).join(', ')} e ${nomes.at(-1)}` : nomes[0]
}

export function complementosDeDestaque(itens) {
  const destacados = itens.filter((item) => item.destaque).map((item) => item.rotulo)
  const semLote = itens.filter((item) => item.sem_lote_no_periodo).map((item) => item.rotulo)
  return [
    destacados.length ? `Em destaque: ${emLista(destacados)}.` : '',
    semLote.length ? `Sem lote no período: ${emLista(semLote)}.` : '',
  ].filter(Boolean)
}

export function linhaDosOutros(resposta, metrica, formatador) {
  const outros = resposta?.outros
  if (!outros) return null

  const dados = { ...outros, agrupar_por: resposta.agrupar_por }
  const valor = outros[metrica]

  if (outros.unidades_misturadas) {
    const lotes =
      vazio(outros.quantidade_lotes) || resposta.agrupar_por === 'lote'
        ? ''
      : `, em ${outros.quantidade_lotes} ${Number(outros.quantidade_lotes) === 1 ? 'lote' : 'lotes'}`
    return {
      rotulo: outros.rotulo,
      valor: vazio(valor) ? 'unidades diferentes' : formatador(valor),
      frase: `${outros.rotulo}: ${custo(dados)}${lotes}. As quantidades não são somadas porque estão em unidades diferentes.`,
    }
  }

  return {
    rotulo: outros.rotulo,
    valor: vazio(valor) ? '—' : formatador(valor),
    frase: `${outros.rotulo}: ${vazio(valor) ? custo(dados) : FRASES[metrica](dados)}.`,
  }
}
