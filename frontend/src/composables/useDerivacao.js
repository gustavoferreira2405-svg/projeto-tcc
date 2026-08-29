import { computed, unref } from 'vue'

/**
 * Espelho, no navegador, das fórmulas do CustoService e do IndicadorService.
 *
 * Serve só para dar resposta imediata enquanto o operador digita: ele vê o
 * rendimento e o custo do lote se formarem antes de salvar. O valor que vale
 * é sempre o que o servidor devolve — este cálculo nunca é enviado à API.
 *
 * Se as fórmulas mudarem no back-end, precisam mudar aqui também. O teste
 * dessa equivalência está em backend/tests/Unit/DerivacaoTest.php.
 */
export function useDerivacao(materiasPrimas, custos, quantidadeProduzida) {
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

  const custoOutros = computed(() =>
    arredondar(
      unref(custos).reduce((soma, linha) => soma + numero(linha.valor), 0),
      2,
    ),
  )

  const custoTotal = computed(() => arredondar(custoMateriaPrima.value + custoOutros.value, 2))

  const custoUnitario = computed(() => {
    const produzido = numero(unref(quantidadeProduzida))
    return produzido > 0 ? arredondar(custoTotal.value / produzido, 4) : null
  })

  /** Base do rendimento: só a matéria-prima marcada como principal. */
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

  // Derivado do rendimento já arredondado, para que os dois sempre somem 100.
  const desperdicioPct = computed(() =>
    rendimentoPct.value === null ? null : arredondar(100 - rendimentoPct.value, 2),
  )

  return {
    custoMateriaPrima,
    custoOutros,
    custoTotal,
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
