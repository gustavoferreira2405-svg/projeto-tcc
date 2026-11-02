import { describe, expect, it } from 'vitest'
import { ref } from 'vue'

import { useDerivacao } from '@/composables/useDerivacao'

describe('useDerivacao', () => {
  it('o rendimento soma todas as linhas da matéria-prima principal', () => {
    const linhas = ref([
      { materia_prima_id: 1, principal: true, quantidade_utilizada: '100', custo_unitario: 2 },
      { materia_prima_id: 1, principal: false, quantidade_utilizada: '50', custo_unitario: 2 },
      { materia_prima_id: 2, principal: false, quantidade_utilizada: '93', custo_unitario: 0.5 },
    ])

    const derivados = useDerivacao(linhas, ref('93'))

    expect(derivados.materiaPrimaPrincipal.value).toBe(150)
    expect(derivados.consumoMateriaPrima.value).toBe(243)
    expect(derivados.rendimentoPct.value).toBe(62)
    expect(derivados.desperdicioPct.value).toBe(38)
  })

  it('a matéria-prima principal pode estar em qualquer linha', () => {
    const linhas = ref([
      { materia_prima_id: 2, principal: false, quantidade_utilizada: '93', custo_unitario: 0.5 },
      { materia_prima_id: 1, principal: false, quantidade_utilizada: '50', custo_unitario: 2 },
      { materia_prima_id: 1, principal: true, quantidade_utilizada: '100', custo_unitario: 2 },
    ])

    expect(useDerivacao(linhas, ref('93')).materiaPrimaPrincipal.value).toBe(150)
  })

  it('antes de escolher o recebimento, conta só a linha principal', () => {
    const linhas = ref([
      { materia_prima_id: null, principal: true, quantidade_utilizada: '100', custo_unitario: 0 },
      { materia_prima_id: null, principal: false, quantidade_utilizada: '50', custo_unitario: 0 },
    ])

    const derivados = useDerivacao(linhas, ref('60'))

    expect(derivados.materiaPrimaPrincipal.value).toBe(100)
    expect(derivados.rendimentoPct.value).toBe(60)
  })

  it('sem linha principal não há rendimento', () => {
    const linhas = ref([{ materia_prima_id: 1, principal: false, quantidade_utilizada: '100', custo_unitario: 2 }])

    const derivados = useDerivacao(linhas, ref('60'))

    expect(derivados.materiaPrimaPrincipal.value).toBeNull()
    expect(derivados.rendimentoPct.value).toBeNull()
    expect(derivados.desperdicioPct.value).toBeNull()
  })
})
