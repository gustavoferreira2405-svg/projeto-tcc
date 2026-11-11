<script setup>
import { computed, nextTick, ref, useId, watch } from 'vue'

import { etiquetasApi } from '@/api/etiquetas'
import { mensagemDeErro } from '@/api/http'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import { mensagemDeErroEmArquivo, salvarArquivo } from '@/composables/useDownload'
import { plural } from '@/composables/useFormatacao'
import { useAvisosStore } from '@/stores/avisos'

const props = defineProps({
  aberto: { type: Boolean, default: false },
  tipo: { type: String, required: true, validator: (tipo) => ['recebimentos', 'lotes'].includes(tipo) },
  registros: { type: Array, default: () => [] },
})

const emit = defineEmits(['fechar'])

const id = useId()
const modelo = ref(null)
const carregandoModelo = ref(false)
const erroModelo = ref('')
const copias = ref({})
const inicio = ref(1)
const conferir = ref(false)
const gerando = ref(false)
const erro = ref('')

const porFolha = computed(() => modelo.value?.etiquetas_por_folha ?? 0)
const maximo = computed(() => modelo.value?.etiquetas_maximas ?? Infinity)

function quantidade(registro) {
  const valor = Number(copias.value[registro.id])
  return Number.isInteger(valor) && valor >= 1 ? valor : 0
}

const total = computed(() => props.registros.reduce((soma, registro) => soma + quantidade(registro), 0))
const folhas = computed(() => (porFolha.value ? Math.ceil((inicio.value - 1 + total.value) / porFolha.value) : 0))
const acimaDoLimite = computed(() => total.value > maximo.value)
const semCopias = computed(() => props.registros.filter((registro) => quantidade(registro) === 0))

const posicoes = computed(() =>
  Array.from({ length: porFolha.value }, (_, indice) => ({
    numero: indice + 1,
    linha: Math.floor(indice / modelo.value.colunas) + 1,
    coluna: (indice % modelo.value.colunas) + 1,
  })),
)

function estado(numero) {
  if (numero < inicio.value) return 'usada'
  if (numero < inicio.value + total.value) return 'impressa'
  return 'livre'
}

const nomeDoArquivo = computed(() =>
  props.registros.length === 1
    ? `etiquetas-${props.registros[0].codigo}.pdf`
    : `etiquetas-de-${props.registros.length}-${props.tipo}.pdf`,
)

async function carregarModelo() {
  carregandoModelo.value = true
  erroModelo.value = ''
  try {
    modelo.value = await etiquetasApi.folha()
  } catch (e) {
    erroModelo.value = mensagemDeErro(e, 'Não foi possível carregar o modelo da folha.')
  } finally {
    carregandoModelo.value = false
  }
}

watch(
  () => props.aberto,
  (aberto) => {
    if (!aberto) return
    copias.value = Object.fromEntries(props.registros.map((registro) => [registro.id, 1]))
    inicio.value = 1
    conferir.value = false
    erro.value = ''
    carregarModelo()
  },
  { immediate: true },
)

async function gerar() {
  erro.value = ''
  conferir.value = true

  if (semCopias.value.length) {
    erro.value = 'Informe pelo menos uma cópia em cada linha.'
    await nextTick()
    document.getElementById(`${id}-copias-${semCopias.value[0].id}`)?.focus()
    return
  }

  if (acimaDoLimite.value) return

  gerando.value = true
  try {
    const arquivo = await etiquetasApi.imprimir(
      props.tipo,
      props.registros.map((registro) => ({ id: registro.id, copias: quantidade(registro) })),
      inicio.value,
    )
    salvarArquivo(arquivo, nomeDoArquivo.value)
    useAvisosStore().avisar(`PDF das etiquetas gerado: ${nomeDoArquivo.value}.`)
    emit('fechar')
  } catch (e) {
    erro.value = await mensagemDeErroEmArquivo(e, 'Não foi possível gerar as etiquetas agora.')
  } finally {
    gerando.value = false
  }
}
</script>

<template>
  <ModalDialogo :aberto="aberto" titulo="Imprimir etiquetas" largura-maxima="580px" @fechar="emit('fechar')">
    <form :id="`${id}-form`" class="pilha pilha--sm" novalidate @submit.prevent="gerar">
      <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>

      <div class="lista">
        <div class="registros__topo" aria-hidden="true">
          <span>{{ tipo === 'lotes' ? 'Lote' : 'Recebimento' }}</span>
          <span>Cópias</span>
        </div>
        <ul class="registros">
          <li v-for="registro in registros" :key="registro.id" class="registro">
            <span class="registro__texto">
              <strong class="numero">{{ registro.codigo }}</strong>
              <span class="registro__nome">{{ registro.nome }}</span>
            </span>
            <input
              :id="`${id}-copias-${registro.id}`"
              v-model.number="copias[registro.id]"
              class="campo__entrada registro__copias"
              type="number"
              min="1"
              :max="Number.isFinite(maximo) ? maximo : undefined"
              step="1"
              inputmode="numeric"
              :aria-label="`Cópias de ${registro.codigo}`"
              :aria-invalid="conferir && quantidade(registro) === 0"
            />
          </li>
        </ul>
      </div>

      <p v-if="acimaDoLimite" :id="`${id}-limite`" class="alerta alerta--atencao" role="alert">
        <strong class="alerta__rotulo">Atenção.</strong>
        Cada impressão pode ter até {{ maximo }} etiquetas. Você pediu {{ total }}. Diminua as cópias ou imprima em
        duas vezes.
      </p>

      <p v-if="carregandoModelo" class="texto-secundario" role="status">Carregando o modelo da folha…</p>
      <p v-else-if="erroModelo" class="alerta alerta--erro" role="alert">
        {{ erroModelo }}
        <button class="botao-link" type="button" @click="carregarModelo">Tentar de novo</button>
      </p>
      <fieldset v-else-if="modelo" class="folha">
        <legend class="campo__rotulo">Começar na etiqueta</legend>
        <p :id="`${id}-ajuda-folha`" class="campo__ajuda">
          Escolha a primeira etiqueta livre da folha. As anteriores ficam em branco, para aproveitar uma folha já usada.
        </p>
        <div class="folha__corpo">
          <div
            class="folha__grade"
            :style="{ gridTemplateColumns: `repeat(${modelo.colunas}, minmax(0, 1fr))` }"
            :aria-describedby="`${id}-ajuda-folha`"
          >
            <label
              v-for="posicao in posicoes"
              :key="posicao.numero"
              class="folha__etiqueta"
              :class="[`folha__etiqueta--${estado(posicao.numero)}`, { 'folha__etiqueta--inicio': posicao.numero === inicio }]"
            >
              <input
                v-model.number="inicio"
                class="apenas-leitor"
                type="radio"
                :name="`${id}-inicio`"
                :value="posicao.numero"
                :aria-label="`Etiqueta ${posicao.numero}, linha ${posicao.linha}, coluna ${posicao.coluna}`"
              />
              <span aria-hidden="true">{{ posicao.numero }}</span>
            </label>
          </div>
          <ul class="folha__legenda">
            <li><span class="amostra amostra--usada" aria-hidden="true" />Já usada</li>
            <li><span class="amostra amostra--impressa" aria-hidden="true" />Recebe etiqueta</li>
            <li><span class="amostra" aria-hidden="true" />Livre</li>
          </ul>
        </div>
      </fieldset>

      <p v-if="modelo" class="resumo" role="status">
        <template v-if="total">
          <strong>{{ plural(total, 'etiqueta', 'etiquetas') }} em {{ plural(folhas, 'folha', 'folhas') }}</strong>,
          começando na etiqueta {{ inicio }} da primeira folha.
        </template>
        <template v-else>Informe as cópias para ver quantas folhas vão sair.</template>
      </p>

      <p class="alerta alerta--info">Na impressão, escolha tamanho real (100%), sem ajustar à página.</p>
    </form>

    <template #acoes>
      <button class="botao botao--secundario" type="button" @click="emit('fechar')">Cancelar</button>
      <button
        class="botao botao--primario"
        type="submit"
        :form="`${id}-form`"
        :disabled="gerando || !modelo || acimaDoLimite"
        :aria-busy="gerando"
        :aria-describedby="acimaDoLimite ? `${id}-limite` : undefined"
      >
        {{ gerando ? 'Gerando o PDF…' : 'Gerar PDF' }}
      </button>
    </template>
  </ModalDialogo>
</template>

<style scoped>
.lista {
  display: grid;
  gap: var(--espaco-1);
}

.registros__topo,
.registro {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 6.5rem;
  align-items: center;
  gap: var(--espaco-3);
}

.registros__topo {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-700);
}

.registros__topo span:last-child {
  text-align: right;
}

.registros {
  display: grid;
  max-height: 15rem;
  margin: 0;
  padding: 0;
  overflow-y: auto;
  list-style: none;
  border-top: 1px solid var(--borda);
}

.registro {
  padding: var(--espaco-2) 0;
  border-bottom: 1px solid var(--borda);
}

.registro__texto {
  display: grid;
  min-width: 0;
}

.registro__nome {
  overflow: hidden;
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.registro__copias {
  min-height: var(--alvo);
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.folha {
  display: grid;
  gap: var(--espaco-2);
  min-width: 0;
  margin: 0;
  padding: 0;
  border: 0;
}

.folha__corpo {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-start;
  gap: var(--espaco-4);
}

.folha__grade {
  display: grid;
  gap: 3px;
  width: min(100%, 17rem);
  padding: 6px;
  border: 1px solid var(--borda);
  border-radius: var(--raio-sm);
  background: var(--cinza-50);
}

.folha__etiqueta {
  display: grid;
  place-items: center;
  min-height: var(--alvo);
  aspect-ratio: 63.5 / 38.1;
  border: 1px solid var(--cinza-300);
  border-radius: 3px;
  background: var(--branco);
  color: var(--cinza-700);
  font-size: var(--tipo-compacto);
  font-variant-numeric: tabular-nums;
  cursor: pointer;
}

.folha__etiqueta:hover {
  border-color: var(--verde-500);
}

.folha__etiqueta:focus-within {
  outline: 3px solid var(--verde-500);
  outline-offset: 1px;
}

.amostra {
  width: 1.75rem;
  height: 1.05rem;
  border: 1px solid var(--cinza-300);
  border-radius: 3px;
  background: var(--branco);
}

.folha__etiqueta--usada,
.amostra--usada {
  background: repeating-linear-gradient(135deg, var(--cinza-100) 0 4px, var(--branco) 4px 8px);
  color: var(--cinza-500);
}

.folha__etiqueta--impressa,
.amostra--impressa {
  border-color: var(--verde-500);
  background: var(--verde-100);
  color: var(--verde-900);
}

.folha__etiqueta--inicio {
  border-width: 2px;
  border-color: var(--verde-700);
  font-weight: 700;
}

.folha__legenda {
  display: grid;
  gap: var(--espaco-2);
  margin: 0;
  padding: 0;
  list-style: none;
  font-size: var(--tipo-compacto);
  color: var(--cinza-700);
}

.folha__legenda li {
  display: flex;
  align-items: center;
  gap: var(--espaco-2);
}

.resumo {
  margin: 0;
}

@media (prefers-reduced-motion: no-preference) {
  .folha__etiqueta {
    transition: background-color 0.12s ease-out, border-color 0.12s ease-out;
  }
}
</style>
