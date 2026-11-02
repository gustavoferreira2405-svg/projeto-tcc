import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { describe, expect, it } from 'vitest'

import { interpretar } from '@/etiquetas'

const exemplos = JSON.parse(readFileSync(resolve(process.cwd(), '../backend/tests/Fixtures/etiquetas.json'), 'utf8'))

describe('interpretar, com os mesmos exemplos do servidor', () => {
  it.each(exemplos.interpretar.map((exemplo) => [exemplo.descricao, exemplo]))('%s', (_, exemplo) => {
    expect(interpretar(exemplo.texto)).toEqual(exemplo.resultado)
  })

  it.each(exemplos.montar.map((exemplo) => [exemplo.descricao, exemplo]))('lê de volta o QR Code da %s', (_, exemplo) => {
    expect(interpretar(exemplo.conteudo)).toEqual({
      empresa_id: exemplo.empresa_id,
      codigo: exemplo.codigo,
      tipo: exemplo.tipo,
    })
  })

  it('usa os 26 exemplos do arquivo compartilhado', () => {
    expect(exemplos.interpretar).toHaveLength(26)
  })

  it('não quebra com valor vazio', () => {
    expect(interpretar(undefined)).toBeNull()
    expect(interpretar(null)).toBeNull()
  })
})
