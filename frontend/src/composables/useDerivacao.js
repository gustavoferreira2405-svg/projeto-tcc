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
    const linhas = unref(materiasPrimas)
    const principal = linhas.find((linha) => linha.principal)
    if (!principal) return null
    const daMesmaMateriaPrima = principal.materia_prima_id
      ? linhas.filter((linha) => linha.materia_prima_id === principal.materia_prima_id)
      : [principal]
    return arredondar(
      daMesmaMateriaPrima.reduce((soma, linha) => soma + numero(linha.quantidade_utilizada), 0),
      4,
    )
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
