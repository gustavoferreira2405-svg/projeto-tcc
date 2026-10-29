import { describe, expect, it } from 'vitest'

import { opcaoDeRecebimento } from '@/api/busca'
import {
  filtrarOpcoes,
  normalizarBusca,
  opcaoPeloTexto,
  textoDaOpcao,
  trechosDestacados,
} from '@/composables/useBusca'

const frutas = [
  { valor: 1, rotulo: 'Maçã Fuji' },
  { valor: 2, rotulo: 'Manga Tommy in natura' },
  { valor: 3, rotulo: 'Polpa de Maracujá' },
  { valor: 4, rotulo: 'Acerola', detalhe: 'Fazenda São João' },
  { valor: 5, rotulo: 'Polpa de Acerola', codigo: 'PAC-20260912-001' },
]

describe('busca sem acento', () => {
  it('ignora acentos, maiúsculas e espaços repetidos', () => {
    expect(normalizarBusca('  MAÇÃ   Fují ')).toBe('maca fuji')
  })

  it('encontra "maca" em "Maçã"', () => {
    const { itens } = filtrarOpcoes(frutas, 'maca')
    expect(itens.map((o) => o.valor)).toEqual([1])
  })

  it('combina cada palavra em qualquer campo, inclusive código e detalhe', () => {
    expect(filtrarOpcoes(frutas, 'polpa 0912').itens.map((o) => o.valor)).toEqual([5])
    expect(filtrarOpcoes(frutas, 'sao joao').itens.map((o) => o.valor)).toEqual([4])
  })

  it('põe primeiro o que começa pelo texto digitado', () => {
    expect(filtrarOpcoes(frutas, 'acerola').itens.map((o) => o.valor)).toEqual([4, 5])
    expect(filtrarOpcoes(frutas, 'ma').itens.map((o) => o.valor)).toEqual([1, 2, 3])
  })

  it('corta no limite e informa o total', () => {
    const muitas = Array.from({ length: 230 }, (_, i) => ({ valor: i, rotulo: `Produto ${i}` }))
    const resultado = filtrarOpcoes(muitas, 'produto', 50)
    expect(resultado.itens).toHaveLength(50)
    expect(resultado.total).toBe(230)
  })

  it('destaca o trecho certo mesmo com acento no texto original', () => {
    expect(trechosDestacados('Polpa de Maçã', 'maca')).toEqual([
      { texto: 'Polpa de ', destaque: false },
      { texto: 'Maçã', destaque: true },
    ])
  })

  it('monta o texto do campo com o código antes do nome, sem travessão', () => {
    expect(textoDaOpcao(frutas[4])).toBe('PAC-20260912-001, Polpa de Acerola')
    expect(textoDaOpcao(frutas[0])).toBe('Maçã Fuji')
  })

  it('reconhece o texto digitado só quando aponta para uma opção', () => {
    expect(opcaoPeloTexto(frutas, 'maca fuji')?.valor).toBe(1)
    expect(opcaoPeloTexto(frutas, 'pac-20260912-001')?.valor).toBe(5)
    expect(opcaoPeloTexto(frutas, 'maca')).toBeNull()
    expect(opcaoPeloTexto([...frutas, { valor: 9, rotulo: 'Acerola' }], 'acerola')).toBeNull()
  })
})

describe('opção de recebimento', () => {
  const opcao = opcaoDeRecebimento({
    id: 7,
    codigo: 'ENT-20260912-003',
    numero_lote: 'MA-202609-478',
    materia_prima: { nome: 'Manga Tommy in natura', unidade_medida: 'kg' },
    fornecedor: { nome: 'Sítio Boa Esperança' },
    saldo: '150.0000',
    data_validade: null,
  })

  it('mostra o código do recebimento antes do nome e o lote do fornecedor no detalhe', () => {
    expect(opcao.valor).toBe(7)
    expect(opcao.codigo).toBe('ENT-20260912-003')
    expect(opcao.detalhe).toContain('lote do fornecedor MA-202609-478')
    expect(textoDaOpcao(opcao)).toBe('ENT-20260912-003, Manga Tommy in natura')
  })

  it('é encontrada pelo código do recebimento ou pelo lote do fornecedor', () => {
    expect(filtrarOpcoes([opcao], 'ent-20260912').itens).toHaveLength(1)
    expect(filtrarOpcoes([opcao], 'ma-202609-478').itens).toHaveLength(1)
  })
})
