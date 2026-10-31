import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'

import { dataNoFuso, diasAte, FUSO, hoje, LIMITES } from '@/limites'

describe('hoje no fuso da agroindústria', () => {
  beforeEach(() => {
    vi.useFakeTimers()
    vi.setSystemTime(new Date('2026-10-31T00:30:00Z'))
  })

  afterEach(() => {
    vi.useRealTimers()
  })

  it('às 21h30 de São Paulo ainda é o mesmo dia, mesmo com o UTC já no seguinte', () => {
    expect(new Date().toISOString().slice(0, 10)).toBe('2026-10-31')
    expect(hoje()).toBe('2026-10-30')
    expect(LIMITES.HOJE).toBe('2026-10-30')
    expect(LIMITES.DATA_MINIMA).toBe('2021-10-30')
    expect(LIMITES.DATA_MAXIMA).toBe('2046-10-30')
  })

  it('conta os dias para vencer a partir do dia de São Paulo', () => {
    expect(diasAte('2026-10-30')).toBe(0)
    expect(diasAte('2026-10-31')).toBe(1)
    expect(diasAte('2026-10-29')).toBe(-1)
    expect(diasAte(null)).toBeNull()
  })

  it('calcula na hora de usar, sem guardar o dia em que a página abriu', () => {
    expect(LIMITES.HOJE).toBe('2026-10-30')

    vi.setSystemTime(new Date('2026-10-31T03:00:00Z'))

    expect(LIMITES.HOJE).toBe('2026-10-31')
    expect(diasAte('2026-10-31')).toBe(0)
  })

  it('converte um horário gravado em UTC para o dia de São Paulo', () => {
    expect(dataNoFuso(new Date('2026-10-31T02:59:00Z'))).toBe('2026-10-30')
    expect(dataNoFuso(new Date('2026-10-31T03:00:00Z'))).toBe('2026-10-31')
  })

  it('usa o mesmo fuso do servidor', () => {
    const configuracao = readFileSync(resolve(process.cwd(), '../backend/config/acesso.php'), 'utf8')

    expect(configuracao).toMatch(new RegExp(`'fuso' => '${FUSO}'`))
  })
})
