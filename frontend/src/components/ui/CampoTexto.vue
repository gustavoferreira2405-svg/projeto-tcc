<script setup>
import { computed, useId } from 'vue'

const modelo = defineModel({ type: [String, Number], default: '' })

const props = defineProps({
  rotulo: { type: String, required: true },
  tipo: { type: String, default: 'text' },
  erro: { type: String, default: '' },
  ajuda: { type: String, default: '' },
  obrigatorio: { type: Boolean, default: false },
  multilinha: { type: Boolean, default: false },
  autocomplete: { type: String, default: 'off' },
  inputmode: { type: String, default: undefined },
  passo: { type: String, default: undefined },
  // Espelham os limites do servidor. O navegador barra antes do envio, mas
  // quem decide continua sendo o FormRequest — isto é conveniência, não
  // segurança: qualquer um pode chamar a API direto.
  limiteCaracteres: { type: Number, default: undefined },
  minimo: { type: [String, Number], default: undefined },
  maximo: { type: [String, Number], default: undefined },
})

const id = useId()
const idErro = computed(() => `${id}-erro`)
const idAjuda = computed(() => `${id}-ajuda`)
const idContador = computed(() => `${id}-contador`)

const usados = computed(() => String(modelo.value ?? '').length)

/** Só aparece perto do limite: um contador sempre visível vira ruído. */
const mostrarContador = computed(
  () => props.limiteCaracteres !== undefined && usados.value >= props.limiteCaracteres * 0.8,
)

const noLimite = computed(
  () => props.limiteCaracteres !== undefined && usados.value >= props.limiteCaracteres,
)

const descrito = computed(() => {
  const partes = []
  if (props.erro) partes.push(idErro.value)
  if (props.ajuda) partes.push(idAjuda.value)
  if (mostrarContador.value) partes.push(idContador.value)
  return partes.length ? partes.join(' ') : undefined
})

/**
 * Em campo numérico não-negativo, o navegador aceita digitar "-" e "e" e só
 * reclama no envio — pior, um input[type=number] com texto inválido reporta
 * valor vazio, então o formulário some com o que a pessoa digitou. Bloquear a
 * tecla evita os dois problemas.
 */
const bloqueiaNegativo = computed(
  () => props.tipo === 'number' && props.minimo !== undefined && Number(props.minimo) >= 0,
)

function aoDigitar(evento) {
  if (!bloqueiaNegativo.value) return
  if (['-', '+', 'e', 'E'].includes(evento.key)) evento.preventDefault()
}

/** Colar burla o keydown; aqui a limpeza é sobre o texto colado. */
function aoColar(evento) {
  if (!bloqueiaNegativo.value) return
  const texto = evento.clipboardData?.getData('text') ?? ''
  if (/[-+eE]/.test(texto)) evento.preventDefault()
}
</script>

<template>
  <div class="campo">
    <label class="campo__rotulo" :for="id">
      {{ rotulo }}
      <span v-if="obrigatorio" class="campo__obrigatorio" aria-hidden="true">*</span>
      <span v-if="obrigatorio" class="apenas-leitor">(obrigatório)</span>
    </label>

    <textarea
      v-if="multilinha"
      :id="id"
      v-model="modelo"
      class="campo__entrada campo__entrada--area"
      rows="3"
      :maxlength="limiteCaracteres"
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
    />
    <input
      v-else
      :id="id"
      v-model="modelo"
      class="campo__entrada"
      :type="tipo"
      :step="passo"
      :min="minimo"
      :max="maximo"
      :maxlength="limiteCaracteres"
      :inputmode="inputmode"
      :autocomplete="autocomplete"
      :aria-invalid="Boolean(erro)"
      :aria-describedby="descrito"
      @keydown="aoDigitar"
      @paste="aoColar"
    />

    <span v-if="ajuda" :id="idAjuda" class="campo__ajuda">{{ ajuda }}</span>

    <span
      v-if="mostrarContador"
      :id="idContador"
      class="campo__contador"
      :class="{ 'campo__contador--limite': noLimite }"
      aria-live="polite"
    >
      {{ usados }} de {{ limiteCaracteres }} caracteres
      <template v-if="noLimite">— limite atingido</template>
    </span>

    <span v-if="erro" :id="idErro" class="campo__erro" role="alert">{{ erro }}</span>
  </div>
</template>

<style scoped>
.campo__entrada--area {
  min-height: 84px;
  padding: 0.6rem 0.75rem;
  resize: vertical;
  font-family: inherit;
}

.campo__obrigatorio {
  color: var(--vermelho-600);
}

.campo__contador {
  font-size: 0.8125rem;
  color: var(--cinza-500);
}

.campo__contador--limite {
  color: var(--vermelho-600);
  font-weight: 600;
}
</style>
