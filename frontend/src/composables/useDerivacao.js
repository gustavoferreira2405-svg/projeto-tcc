import { computed, unref } from 'vue'

export function useDerivacao(materiasPrimas, quantidadeProduzida) {
  const numero = (valor) => {
    const n = Number(valor)
    return Number.isFinite(n) ? n : 0
  }

  const custoMateriaPrima = computed(() =>
    arredondar(
      unref(materiasPrimas).reduce(
        (soma, linha) => soma + numero(linha.quantidade_utilizada) * numero(linha.custo_unitario),
        0,
      ),
      2,
    ),
  )

  const custoUnitario = computed(() => {
    const produzido = numero(unref(quantidadeProduzida))
    return produzido > 0 ? arredondar(custoMateriaPrima.value / produzido, 4) : null
  })

  const materiaPrimaPrincipal = computed(() => {
    const principal = unref(materiasPrimas).find((linha) => linha.principal)
    return principal ? numero(principal.quantidade_utilizada) : null
  })

  const consumoMateriaPrima = computed(() =>
    arredondar(
      unref(materiasPrimas).reduce((soma, linha) => soma + numero(linha.quantidade_utilizada), 0),
      4,
    ),
  )

  const rendimentoPct = computed(() => {
    const base = materiaPrimaPrincipal.value
    if (base === null || base <= 0) return null
    return arredondar((numero(unref(quantidadeProduzida)) / base) * 100, 2)
  })

  const desperdicioPct = computed(() =>
    rendimentoPct.value === null ? null : arredondar(100 - rendimentoPct.value, 2),
  )

  return {
    custoMateriaPrima,
    custoUnitario,
    materiaPrimaPrincipal,
    consumoMateriaPrima,
    rendimentoPct,
    desperdicioPct,
  }
}

function arredondar(valor, casas) {
  const fator = 10 ** casas
  return Math.round((valor + Number.EPSILON) * fator) / fator
}
