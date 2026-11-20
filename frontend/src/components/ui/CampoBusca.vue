<script setup>
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'

import {
  filtrarOpcoes,
  normalizarBusca,
  opcaoPeloTexto,
  textoDaOpcao,
  trechosDestacados,
} from '@/composables/useBusca'

const modelo = defineModel({ type: [String, Number], default: '' })

const props = defineProps({
  rotulo: { type: String, required: true },
  opcoes: { type: Array, default: null },
  buscar: { type: Function, default: null },
  opcaoAtual: { type: Object, default: null },
  opcaoTodos: { type: String, default: '' },
  opcoesFixas: { type: Array, default: () => [] },
  placeholder: { type: String, default: '' },
  erro: { type: String, default: '' },
  ajuda: { type: String, default: '' },
  obrigatorio: { type: Boolean, default: false },
  desabilitado: { type: Boolean, default: false },
  limite: { type: Number, default: 50 },
  espera: { type: Number, default: 300 },
})

const emit = defineEmits(['escolher'])

const id = useId()
const idLista = `${id}-lista`
const idAjuda = `${id}-ajuda`
const idErro = `${id}-erro`
const idAviso = `${id}-aviso`

const raiz = ref(null)
const entrada = ref(null)
const lista = ref(null)

const texto = ref('')
const termo = ref('')
const aberta = ref(false)
const ativo = ref(-1)
const editando = ref(false)
const aviso = ref('')
const escolhida = ref(null)
const posicao = ref({})

const resultados = ref([])
const totalNoServidor = ref(0)
const nota = ref('')
const carregando = ref(false)
const falhou = ref(false)
const anuncio = ref('')

const conhecidas = new Map()
const noServidor = computed(() => typeof props.buscar === 'function')
const temValor = computed(() => modelo.value !== '' && modelo.value !== null && modelo.value !== undefined)

const opcaoDeTodos = computed(() =>
  props.opcaoTodos ? { valor: '', rotulo: props.opcaoTodos, todos: true } : null,
)

const fixas = computed(() => props.opcoesFixas.map((opcao) => ({ ...opcao, fixa: true })))

const filtrado = computed(() => {
  if (noServidor.value && carregando.value) {
    const provisorio = filtrarOpcoes(resultados.value, termo.value, props.limite)
    return { itens: provisorio.itens, total: provisorio.itens.length }
  }
  if (noServidor.value) return { itens: resultados.value, total: totalNoServidor.value }
  return filtrarOpcoes(props.opcoes, termo.value, props.limite)
})

const itens = computed(() => {
  const semBusca = !normalizarBusca(termo.value)
  return [
    ...(opcaoDeTodos.value && semBusca ? [opcaoDeTodos.value] : []),
    ...(semBusca ? fixas.value : filtrarOpcoes(fixas.value, termo.value).itens),
    ...filtrado.value.itens,
  ]
})

const ultimaEspecial = computed(() => itens.value.findLastIndex((opcao) => opcao.todos || opcao.fixa))

const total = computed(() => filtrado.value.total)
const mostrados = computed(() => filtrado.value.itens.length)
const cortada = computed(() => total.value > mostrados.value)
const semResultado = computed(() => !carregando.value && !falhou.value && total.value === 0 && Boolean(normalizarBusca(termo.value)))
const descrito = computed(() => [props.erro && idErro, aviso.value && idAviso, props.ajuda && idAjuda].filter(Boolean).join(' ') || undefined)
const textoDeExemplo = computed(() => props.placeholder || props.opcaoTodos || undefined)
const notaVisivel = computed(() => noServidor.value && Boolean(nota.value) && !carregando.value && !falhou.value)

const mesmoValor = (a, b) => String(a ?? '') === String(b ?? '')
const idOpcao = (indice) => `${id}-opcao-${indice}`
const selecionada = (opcao) => (opcao.todos ? !temValor.value : temValor.value && mesmoValor(opcao.valor, modelo.value))

function lembrar(opcao) {
  if (opcao && !opcao.todos) conhecidas.set(String(opcao.valor), opcao)
}

function procurarConhecida(valor) {
  const chave = String(valor)
  if (props.opcaoAtual && mesmoValor(props.opcaoAtual.valor, valor)) return props.opcaoAtual
  const fixa = fixas.value.find((opcao) => mesmoValor(opcao.valor, valor))
  if (fixa) return fixa
  return props.opcoes?.find((opcao) => mesmoValor(opcao.valor, valor)) ?? conhecidas.get(chave) ?? null
}

async function resolverNoServidor(valor) {
  try {
    const resposta = await props.buscar('', { id: valor, limite: 1 })
    const opcao = resposta.opcoes.find((o) => mesmoValor(o.valor, valor))
    if (!opcao || !mesmoValor(modelo.value, valor) || editando.value) return
    lembrar(opcao)
    escolhida.value = opcao
    texto.value = textoDaOpcao(opcao)
  } catch {
    texto.value = ''
  }
}

function sincronizar() {
  if (editando.value) return
  if (!temValor.value) {
    escolhida.value = null
    texto.value = ''
    return
  }
  if (escolhida.value && mesmoValor(escolhida.value.valor, modelo.value)) {
    texto.value = textoDaOpcao(escolhida.value)
    return
  }
  const conhecida = procurarConhecida(modelo.value)
  if (conhecida) {
    escolhida.value = conhecida
    texto.value = textoDaOpcao(conhecida)
  } else if (noServidor.value) {
    resolverNoServidor(modelo.value)
  }
}

watch([modelo, () => props.opcoes, () => props.opcaoAtual], sincronizar, { immediate: true })

let temporizadorBusca = null
let controlador = null
let numeroDoPedido = 0
let escolherAoCarregar = false

async function executarBusca() {
  clearTimeout(temporizadorBusca)
  controlador?.abort()
  controlador = new AbortController()
  const numero = ++numeroDoPedido
  carregando.value = true
  falhou.value = false

  try {
    const resposta = await props.buscar(termo.value, { sinal: controlador.signal, limite: props.limite })
    if (numero !== numeroDoPedido) return
    resposta.opcoes.forEach(lembrar)
    resultados.value = resposta.opcoes
    totalNoServidor.value = resposta.total ?? resposta.opcoes.length
    nota.value = resposta.nota ?? ''
    if (escolherAoCarregar) {
      escolherAoCarregar = false
      const encontrada = resolverDigitado()
      if (encontrada) escolher(encontrada)
    }
  } catch (erro) {
    if (numero !== numeroDoPedido || erro?.name === 'AbortError' || erro?.code === 'ERR_CANCELED') return
    falhou.value = true
    resultados.value = []
    totalNoServidor.value = 0
    nota.value = ''
  } finally {
    if (numero === numeroDoPedido) carregando.value = false
  }
}

function agendarBusca() {
  clearTimeout(temporizadorBusca)
  carregando.value = true
  temporizadorBusca = setTimeout(executarBusca, props.espera)
}

let temporizadorAnuncio = null

watch([aberta, carregando, total, () => termo.value], () => {
  clearTimeout(temporizadorAnuncio)
  temporizadorAnuncio = setTimeout(() => {
    if (!aberta.value) return
    if (carregando.value) anuncio.value = 'Buscando opções.'
    else if (falhou.value) anuncio.value = 'Não foi possível buscar as opções.'
    else {
      const situacao = semResultado.value
        ? `Nenhum resultado para ${termo.value.trim()}.`
        : cortada.value
          ? `Mostrando ${mostrados.value} de ${total.value} opções. Continue digitando para refinar.`
          : total.value === 1
            ? '1 opção disponível.'
            : `${total.value} opções disponíveis.`
      anuncio.value = notaVisivel.value ? `${situacao} ${nota.value}` : situacao
    }
  }, 450)
})

function posicionar() {
  const caixa = entrada.value?.getBoundingClientRect()
  if (!caixa) return
  const visivel = window.visualViewport
  const topoVisivel = visivel ? visivel.offsetTop : 0
  const baseVisivel = visivel ? visivel.offsetTop + visivel.height : window.innerHeight
  const abaixo = baseVisivel - caixa.bottom - 12
  const acima = caixa.top - topoVisivel - 12
  const paraCima = abaixo < 180 && acima > abaixo
  const altura = Math.max(132, Math.min(340, paraCima ? acima : abaixo))

  posicao.value = {
    left: `${caixa.left}px`,
    width: `${caixa.width}px`,
    maxHeight: `${altura}px`,
    ...(paraCima ? { bottom: `${window.innerHeight - caixa.top + 4}px` } : { top: `${caixa.bottom + 4}px` }),
  }
}

let quadro = 0
function reposicionar() {
  cancelAnimationFrame(quadro)
  quadro = requestAnimationFrame(posicionar)
}

function escutar(ligar) {
  const metodo = ligar ? 'addEventListener' : 'removeEventListener'
  window[metodo]('scroll', reposicionar, true)
  window[metodo]('resize', reposicionar)
  window.visualViewport?.[metodo]('resize', reposicionar)
  window.visualViewport?.[metodo]('scroll', reposicionar)
}

let rolouNestaVisita = false

function trazerParaCima() {
  if (rolouNestaVisita || !window.matchMedia?.('(max-width: 768px)').matches) return
  rolouNestaVisita = true
  raiz.value?.scrollIntoView?.({ block: 'start' })
}

async function rolarAteAtivo() {
  await nextTick()
  if (ativo.value < 0) return
  lista.value?.children[ativo.value]?.scrollIntoView?.({ block: 'nearest' })
}

function abrir({ completa = false } = {}) {
  if (props.desabilitado) return
  if (completa) termo.value = ''
  const jaAberta = aberta.value
  aberta.value = true
  if (!jaAberta) {
    trazerParaCima()
    posicionar()
    escutar(true)
  }
  if (completa) {
    ativo.value = itens.value.findIndex(selecionada)
    rolarAteAtivo()
  }
  if (noServidor.value && completa) executarBusca()
}

function fechar() {
  if (!aberta.value) return
  aberta.value = false
  ativo.value = -1
  escutar(false)
}

function escolher(opcao) {
  editando.value = false
  aviso.value = ''
  fechar()
  if (!opcao || opcao.todos) {
    escolhida.value = null
    texto.value = ''
    termo.value = ''
    if (temValor.value) modelo.value = ''
    emit('escolher', null)
    return
  }
  lembrar(opcao)
  escolhida.value = opcao
  texto.value = textoDaOpcao(opcao)
  termo.value = ''
  if (!mesmoValor(modelo.value, opcao.valor)) modelo.value = opcao.valor
  emit('escolher', opcao)
}

function limpar() {
  escolher(null)
  entrada.value?.focus()
}

function reverter() {
  editando.value = false
  termo.value = ''
  texto.value = escolhida.value ? textoDaOpcao(escolhida.value) : ''
}

function candidatas() {
  return [...fixas.value, ...filtrado.value.itens, ...(props.opcoes ?? []), ...conhecidas.values()]
}

function resolverDigitado() {
  const digitado = texto.value.trim()
  if (!digitado) return null
  const exata = opcaoPeloTexto(candidatas(), digitado)
  if (exata) return exata
  const unica = filtrado.value.itens.length === 1 && total.value === 1 ? filtrado.value.itens[0] : null
  return unica
}

function validarAoSair() {
  if (!editando.value) return
  const digitado = texto.value.trim()
  if (!digitado) {
    escolher(null)
    return
  }
  const exata = opcaoPeloTexto(candidatas(), digitado)
  if (exata) {
    escolher(exata)
    return
  }
  reverter()
  const destino = escolhida.value
    ? `O campo voltou para “${textoDaOpcao(escolhida.value)}”.`
    : props.opcaoTodos
      ? `O filtro voltou para “${props.opcaoTodos}”.`
      : 'Escolha uma das opções da lista.'
  aviso.value = `“${digitado}” não está na lista. ${destino}`
}

function aoDigitar(evento) {
  texto.value = evento.target.value
  termo.value = texto.value
  editando.value = true
  aviso.value = ''
  ativo.value = -1
  abrir()
  if (noServidor.value) agendarBusca()
}

function mover(passo) {
  const quantidade = itens.value.length
  if (!quantidade) return
  ativo.value = ativo.value < 0 ? (passo > 0 ? 0 : quantidade - 1) : (ativo.value + passo + quantidade) % quantidade
  rolarAteAtivo()
}

function aoTeclar(evento) {
  switch (evento.key) {
    case 'ArrowDown':
      evento.preventDefault()
      if (!aberta.value) abrir({ completa: !editando.value })
      else if (!evento.altKey) mover(1)
      break
    case 'ArrowUp':
      evento.preventDefault()
      if (!aberta.value) abrir({ completa: !editando.value })
      mover(-1)
      break
    case 'Enter': {
      if (aberta.value && ativo.value >= 0 && itens.value[ativo.value]) {
        evento.preventDefault()
        escolher(itens.value[ativo.value])
        break
      }
      if (!editando.value) {
        if (aberta.value) {
          evento.preventDefault()
          fechar()
        }
        break
      }
      evento.preventDefault()
      if (carregando.value) {
        escolherAoCarregar = true
        break
      }
      const encontrada = resolverDigitado()
      if (encontrada) escolher(encontrada)
      break
    }
    case 'Escape':
      if (aberta.value) {
        evento.preventDefault()
        evento.stopPropagation()
        fechar()
      } else if (editando.value) {
        evento.preventDefault()
        evento.stopPropagation()
        reverter()
      }
      break
    case 'Tab':
      fechar()
      break
  }
}

function aoClicarNaEntrada() {
  if (!aberta.value) abrir({ completa: !editando.value })
}

function alternarLista() {
  if (aberta.value) fechar()
  else abrir({ completa: true })
  entrada.value?.focus()
}

function aoSairDoCampo(evento) {
  if (raiz.value?.contains(evento.relatedTarget)) return
  fechar()
  validarAoSair()
  rolouNestaVisita = false
  escolherAoCarregar = false
}

onBeforeUnmount(() => {
  escutar(false)
  clearTimeout(temporizadorBusca)
  clearTimeout(temporizadorAnuncio)
  cancelAnimationFrame(quadro)
  controlador?.abort()
})

defineExpose({ focar: () => entrada.value?.focus() })
</script>

<template>
  <div ref="raiz" class="campo campo-busca" @focusout="aoSairDoCampo">
    <label class="campo__rotulo" :for="id">
      {{ rotulo }}
      <span v-if="obrigatorio" class="campo-busca__obrigatorio" aria-hidden="true">*</span>
      <span v-if="obrigatorio" class="apenas-leitor">(obrigatório)</span>
    </label>
    <div class="campo-busca__caixa">
      <input
        :id="id"
        ref="entrada"
        :value="texto"
        class="campo__entrada campo-busca__entrada"
        :class="{ 'campo-busca__entrada--com-limpar': (temValor || texto) && !desabilitado }"
        type="text"
        role="combobox"
        autocomplete="off"
        autocapitalize="off"
        spellcheck="false"
        enterkeyhint="done"
        aria-autocomplete="list"
        :aria-expanded="aberta"
        :aria-controls="idLista"
        :aria-activedescendant="aberta && ativo >= 0 ? idOpcao(ativo) : undefined"
        :aria-required="obrigatorio || undefined"
        :aria-invalid="Boolean(erro)"
        :aria-describedby="descrito"
        :placeholder="textoDeExemplo"
        :disabled="desabilitado"
        @input="aoDigitar"
        @keydown="aoTeclar"
        @click="aoClicarNaEntrada"
      />
      <button
        v-if="(temValor || texto) && !desabilitado"
        class="campo-busca__botao campo-busca__botao--limpar"
        type="button"
        tabindex="-1"
        :aria-label="`Limpar ${rotulo}`"
        @pointerdown.prevent
        @mousedown.prevent
        @click="limpar"
      >
        <svg viewBox="0 0 20 20" width="18" height="18" aria-hidden="true" focusable="false">
          <path d="m6 6 8 8M14 6l-8 8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
        </svg>
      </button>
      <button
        v-if="!desabilitado"
        class="campo-busca__botao"
        type="button"
        tabindex="-1"
        :aria-label="aberta ? `Fechar a lista de ${rotulo}` : `Abrir a lista de ${rotulo}`"
        :aria-expanded="aberta"
        :aria-controls="idLista"
        @pointerdown.prevent
        @mousedown.prevent
        @click="alternarLista"
      >
        <svg
          class="campo-busca__seta"
          :class="{ 'campo-busca__seta--aberta': aberta }"
          viewBox="0 0 20 20"
          width="18"
          height="18"
          aria-hidden="true"
          focusable="false"
        >
          <path d="m5.5 7.75 4.5 4.5 4.5-4.5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
    </div>

    <div
      v-show="aberta"
      class="campo-busca__painel"
      :style="posicao"
      @pointerdown.prevent
      @mousedown.prevent
    >
      <ul :id="idLista" ref="lista" class="campo-busca__lista" role="listbox" :aria-label="rotulo" :aria-busy="carregando">
        <li
          v-for="(opcao, indice) in itens"
          :id="idOpcao(indice)"
          :key="opcao.todos ? 'todos' : String(opcao.valor)"
          class="campo-busca__opcao"
          :class="{
            'campo-busca__opcao--ativa': indice === ativo,
            'campo-busca__opcao--todos': opcao.todos,
            'campo-busca__opcao--fixa': opcao.fixa,
            'campo-busca__opcao--ultima-especial': indice === ultimaEspecial,
          }"
          role="option"
          :aria-selected="selecionada(opcao)"
          @pointermove="ativo = indice"
          @click="escolher(opcao)"
        >
          <span class="campo-busca__principal">
            <span v-if="opcao.codigo" class="campo-busca__codigo">
              <template v-for="(trecho, t) in trechosDestacados(opcao.codigo, termo)" :key="t">
                <mark v-if="trecho.destaque">{{ trecho.texto }}</mark>
                <template v-else>{{ trecho.texto }}</template>
              </template>
            </span>
            <span class="campo-busca__nome">
              <template v-for="(trecho, t) in trechosDestacados(opcao.rotulo, termo)" :key="t">
                <mark v-if="trecho.destaque">{{ trecho.texto }}</mark>
                <template v-else>{{ trecho.texto }}</template>
              </template>
            </span>
            <span v-if="opcao.inativo" class="etiqueta etiqueta--aviso campo-busca__inativo">inativo</span>
          </span>
          <span v-if="opcao.detalhe" class="campo-busca__detalhe">
            <template v-for="(trecho, t) in trechosDestacados(opcao.detalhe, termo)" :key="t">
              <mark v-if="trecho.destaque">{{ trecho.texto }}</mark>
              <template v-else>{{ trecho.texto }}</template>
            </template>
          </span>
          <svg
            v-if="selecionada(opcao)"
            class="campo-busca__marca"
            viewBox="0 0 20 20"
            width="18"
            height="18"
            aria-hidden="true"
            focusable="false"
          >
            <path d="m4.5 10.5 3.5 3.5 7.5-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </li>
      </ul>
      <p v-if="carregando" :class="mostrados ? 'campo-busca__dica' : 'campo-busca__estado'">Buscando…</p>
      <p v-else-if="falhou" class="campo-busca__estado">
        Não foi possível buscar as opções.
        <button class="botao-link" type="button" @click="executarBusca">Tentar de novo</button>
      </p>
      <p v-else-if="semResultado" class="campo-busca__estado">
        Nenhum resultado para “{{ termo.trim() }}”.
      </p>
      <p v-else-if="!total && !itens.length" class="campo-busca__estado">Nenhuma opção disponível.</p>
      <p v-else-if="cortada" class="campo-busca__dica">
        Mostrando {{ mostrados }} de {{ total }}. Continue digitando para refinar.
      </p>
      <p v-if="notaVisivel" class="campo-busca__dica">{{ nota }}</p>
    </div>

    <span v-if="ajuda" :id="idAjuda" class="campo__ajuda">{{ ajuda }}</span>
    <span v-if="aviso" :id="idAviso" class="campo-busca__aviso" role="status">{{ aviso }}</span>
    <span v-if="erro" :id="idErro" class="campo__erro" role="alert">{{ erro }}</span>
    <span class="apenas-leitor" role="status" aria-live="polite">{{ aberta ? anuncio : '' }}</span>
  </div>
</template>

<style scoped>
.campo-busca {
  scroll-margin-top: calc(var(--altura-topo, 0px) + var(--espaco-3));
}

.campo-busca__obrigatorio {
  color: var(--vermelho-600);
}

.campo-busca__caixa {
  position: relative;
}

.campo-busca__entrada {
  padding-right: 44px;
  text-overflow: ellipsis;
}

.campo-busca__entrada--com-limpar {
  padding-right: 84px;
}

.campo-busca__entrada:disabled {
  background: var(--cinza-50);
  color: var(--cinza-500);
}

.campo-busca__botao {
  position: absolute;
  top: 1px;
  right: 1px;
  bottom: 1px;
  display: inline-grid;
  place-items: center;
  width: 40px;
  padding: 0;
  background: transparent;
  border: none;
  border-radius: 0 var(--raio-sm) var(--raio-sm) 0;
  color: var(--cinza-700);
  cursor: pointer;
}

.campo-busca__botao--limpar {
  right: 41px;
  border-radius: 0;
  color: var(--cinza-500);
}

.campo-busca__botao:hover {
  background: var(--cinza-100);
  color: var(--cinza-900);
}

.campo-busca__seta {
  transition: transform 0.15s ease-out;
}

.campo-busca__seta--aberta {
  transform: rotate(180deg);
}

.campo-busca__painel {
  position: fixed;
  z-index: 120;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  background: var(--branco);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
  box-shadow: var(--sombra-md);
}

.campo-busca__lista {
  flex: 1 1 auto;
  min-height: 0;
  margin: 0;
  padding: var(--espaco-1) 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  list-style: none;
}

.campo-busca__lista:empty {
  display: none;
}

.campo-busca__opcao {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 2px;
  min-height: var(--alvo);
  padding: var(--espaco-2) calc(var(--espaco-3) + 26px) var(--espaco-2) var(--espaco-3);
  cursor: pointer;
  color: var(--cinza-900);
}

.campo-busca__opcao--ativa {
  background: var(--verde-100);
}

.campo-busca__opcao--todos,
.campo-busca__opcao--fixa {
  color: var(--cinza-700);
}

.campo-busca__opcao--ultima-especial {
  border-bottom: 1px solid var(--cinza-100);
}

.campo-busca__opcao[aria-selected='true'] .campo-busca__nome {
  font-weight: 650;
}

.campo-busca__principal {
  display: flex;
  flex-wrap: wrap;
  align-items: baseline;
  gap: 0 var(--espaco-2);
  min-width: 0;
}

.campo-busca__codigo {
  font-stretch: var(--largura-tabela);
  font-weight: 700;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}

.campo-busca__nome {
  min-width: 0;
  overflow-wrap: anywhere;
}

.campo-busca__inativo {
  margin-left: 0;
}

.campo-busca__detalhe {
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.campo-busca__opcao mark {
  padding: 0;
  background: transparent;
  color: inherit;
  font-weight: 750;
  text-decoration: underline;
  text-decoration-color: var(--verde-500);
  text-decoration-thickness: 2px;
  text-underline-offset: 0.15em;
}

.campo-busca__marca {
  position: absolute;
  top: 50%;
  right: var(--espaco-3);
  margin-top: -9px;
  color: var(--verde-700);
}

.campo-busca__estado,
.campo-busca__dica {
  flex: none;
  margin: 0;
  padding: var(--espaco-3);
  font-size: var(--tipo-rotulo);
  color: var(--cinza-700);
}

.campo-busca__dica {
  padding-block: var(--espaco-2);
  border-top: 1px solid var(--cinza-100);
  background: var(--cinza-50);
  font-size: var(--tipo-meta);
  color: var(--cinza-500);
}

.campo-busca__aviso {
  display: flex;
  align-items: flex-start;
  gap: var(--espaco-1);
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--atencao-texto);
}

.campo-busca__aviso::before {
  content: '';
  flex: none;
  width: 14px;
  height: 14px;
  margin-top: 0.1em;
  background: currentColor;
  -webkit-mask: var(--icone-alerta) center / contain no-repeat;
  mask: var(--icone-alerta) center / contain no-repeat;
}

@media (max-width: 768px) {
  .campo-busca__entrada {
    padding-right: 48px;
  }

  .campo-busca__entrada--com-limpar {
    padding-right: 92px;
  }

  .campo-busca__botao {
    width: 44px;
  }

  .campo-busca__botao--limpar {
    right: 45px;
  }

  .campo-busca__opcao {
    min-height: 48px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .campo-busca__seta {
    transition: none;
  }
}
</style>
