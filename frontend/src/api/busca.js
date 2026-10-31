import { formatarData, formatarQuantidade, plural } from '@/composables/useFormatacao'
import { LIMITES } from '@/limites'

import http from './http'

function parametros(filtros) {
  return Object.fromEntries(
    Object.entries(filtros ?? {})
      .filter(([, valor]) => valor !== undefined && valor !== null && valor !== '' && !(Array.isArray(valor) && !valor.length))
      .map(([chave, valor]) => [chave, typeof valor === 'boolean' ? Number(valor) : valor]),
  )
}

function buscador(caminho, paraOpcao, notaDaResposta = () => '') {
  return (filtros = () => ({})) =>
    async (termo, { sinal, limite, id } = {}) => {
      const atuais = parametros(filtros())
      const params = id ? { ...atuais, id } : { ...atuais, busca: termo || undefined, limite }
      const { data } = await http.get(`${caminho}/opcoes`, { params, signal: sinal })
      return {
        opcoes: data.data.map(paraOpcao),
        total: data.total,
        vencidos: data.vencidos ?? 0,
        nota: id ? '' : notaDaResposta(data, atuais),
      }
    }
}

const notaDeVencidos = (singular, pluralizado) => (data, filtros) =>
  data.vencidos
    ? `${plural(data.vencidos, singular, pluralizado)} em ${formatarData(filtros.validos_em)} não ${data.vencidos === 1 ? 'aparece' : 'aparecem'}.`
    : ''

const juntar = (...partes) => partes.filter(Boolean).join(', ')

const validade = (data) => {
  if (!data) return ''
  return data < LIMITES.HOJE ? `venceu em ${formatarData(data)}` : `vence em ${formatarData(data)}`
}

export function opcaoDeProduto(produto) {
  return { valor: produto.id, rotulo: produto.nome, detalhe: produto.unidade_medida, inativo: produto.ativo === false, dados: produto }
}

export function opcaoDeMateriaPrima(materiaPrima) {
  return {
    valor: materiaPrima.id,
    rotulo: materiaPrima.nome,
    detalhe: materiaPrima.unidade_medida,
    inativo: materiaPrima.ativo === false,
    dados: materiaPrima,
  }
}

export function opcaoDeFornecedor(fornecedor) {
  return { valor: fornecedor.id, rotulo: fornecedor.nome, detalhe: fornecedor.documento ?? undefined, dados: fornecedor }
}

export function opcaoDeCliente(cliente) {
  return {
    valor: cliente.id,
    rotulo: cliente.nome,
    detalhe: juntar(cliente.localidade, cliente.documento) || undefined,
    inativo: cliente.ativo === false,
    dados: cliente,
  }
}

export function opcaoDeRecebimento(recebimento) {
  const unidade = recebimento.materia_prima?.unidade_medida
  return {
    valor: recebimento.id,
    codigo: recebimento.codigo,
    rotulo: recebimento.materia_prima?.nome ?? '',
    detalhe: juntar(
      recebimento.numero_lote ? `lote do fornecedor ${recebimento.numero_lote}` : '',
      recebimento.saldo !== null && recebimento.saldo !== undefined ? `saldo ${formatarQuantidade(recebimento.saldo, unidade)}` : '',
      recebimento.fornecedor?.nome,
      validade(recebimento.data_validade),
    ),
    dados: recebimento,
  }
}

export function opcaoDeLote(lote) {
  return {
    valor: lote.id,
    codigo: lote.codigo_lote,
    rotulo: lote.produto?.nome ?? '',
    detalhe: juntar(
      `fabricado em ${formatarData(lote.data_fabricacao)}`,
      lote.saldo !== undefined ? `${formatarQuantidade(lote.saldo, lote.unidade_medida)} disponíveis` : '',
      validade(lote.data_validade),
    ),
    dados: lote,
  }
}

export const buscarProdutos = buscador('/produtos', opcaoDeProduto)
export const buscarMateriasPrimas = buscador('/materias-primas', opcaoDeMateriaPrima)
export const buscarFornecedores = buscador('/fornecedores', opcaoDeFornecedor)
export const buscarClientes = buscador('/clientes', opcaoDeCliente)
export const buscarRecebimentos = buscador(
  '/recebimentos',
  opcaoDeRecebimento,
  notaDeVencidos('recebimento vencido', 'recebimentos vencidos'),
)
export const buscarLotes = buscador('/lotes', opcaoDeLote, notaDeVencidos('lote vencido', 'lotes vencidos'))
