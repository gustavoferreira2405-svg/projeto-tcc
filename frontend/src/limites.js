/**
 * Espelho dos limites de entrada definidos no servidor.
 *
 * A fonte da verdade é backend/app/Support/Limites.php — se mudar lá, muda
 * aqui. O que estes valores fazem é diferente do que a validação do servidor
 * faz, e vale a distinção:
 *
 *   O SERVIDOR decide. Ele recusa o que não pode aceitar, e continua
 *   recusando para quem chamar a API sem passar por esta interface.
 *
 *   A INTERFACE avisa antes. Um seletor de data que oferece o ano 1500, ou um
 *   campo numérico que aceita digitar "-", deixam a pessoa preencher um
 *   formulário inteiro para só então receber um erro. Os atributos min/max/
 *   maxlength transformam isso em algo que o navegador impede na hora.
 */

const hoje = new Date()

function comDeslocamentoDeAnos(anos) {
  const data = new Date(hoje.getFullYear() + anos, hoje.getMonth(), hoje.getDate())
  // ISO local, não UTC: toISOString() em fuso negativo devolve o dia anterior.
  const mes = String(data.getMonth() + 1).padStart(2, '0')
  const dia = String(data.getDate()).padStart(2, '0')
  return `${data.getFullYear()}-${mes}-${dia}`
}

export const LIMITES = {
  // --------------------------------------------------------------- Números
  /** Teto de quantidade e de preço. O produto dos dois precisa caber em
   *  numeric(14,2) — ver o comentário em Limites.php. */
  QUANTIDADE_MAXIMA: 999999.9999,
  QUANTIDADE_MINIMA: 0.0001,
  VALOR_MAXIMO: 999999.9999,

  // ---------------------------------------------------------------- Textos
  NOME: 150,
  TEXTO_LONGO: 2000,
  PROCEDENCIA: 200,
  NUMERO_LOTE: 60,
  DOCUMENTO: 20,
  BUSCA: 100,
  EMAIL: 255,
  SENHA_MINIMA: 8,

  // ----------------------------------------------------------------- Datas
  /** Cinco anos para trás cobre regularização de histórico sem aceitar um ano
   *  digitado errado (2026 → 1026). */
  DATA_MINIMA: comDeslocamentoDeAnos(-5),
  /** Validade: vinte anos à frente. */
  DATA_MAXIMA: comDeslocamentoDeAnos(20),
  HOJE: comDeslocamentoDeAnos(0),
}

export default LIMITES
