<script setup>
import { computed, defineAsyncComponent, nextTick, ref, useId } from 'vue'

import { etiquetasApi } from '@/api/etiquetas'
import { mensagemDeErro } from '@/api/http'
import ModalDialogo from '@/components/ui/ModalDialogo.vue'
import { interpretar, TAMANHO_MAXIMO } from '@/etiquetas'
import { useAuthStore } from '@/stores/auth'

const CameraDeLeitura = defineAsyncComponent(() => import('@/components/etiquetas/CameraDeLeitura.vue'))

const props = defineProps({
  uso: { type: String, required: true, validator: (uso) => ['lote', 'expedicao', 'rastreabilidade'].includes(uso) },
  data: { type: String, default: '' },
  loteId: { type: [Number, String], default: null },
  expedicaoId: { type: [Number, String], default: null },
  incluidos: { type: Array, default: () => [] },
})

const emit = defineEmits(['lido'])

const NOME_DA_DATA = { lote: 'a data de fabricação', expedicao: 'a data da expedição' }

const ERROS_DA_CAMERA = {
  NotAllowedError:
    'O navegador não deu permissão para usar a câmera. Para liberar, use o ícone ao lado do endereço, abra as permissões do site e permita a câmera. Enquanto isso, digite o código.',
  NotFoundError: 'Este aparelho não tem câmera disponível. Digite o código.',
  NotReadableError: 'A câmera está em uso por outro aplicativo. Feche o outro aplicativo ou digite o código.',
  OverconstrainedError: 'A câmera deste aparelho não pôde ser usada. Digite o código.',
  NotSupportedError: 'Este navegador não consegue usar a câmera. Digite o código.',
  StreamApiNotSupportedError: 'Este navegador não consegue usar a câmera. Digite o código.',
  InsecureContextError: 'A câmera só funciona com conexão segura (HTTPS). Digite o código.',
  StreamLoadTimeoutError: 'A câmera demorou para responder. Feche e abra a leitura de novo, ou digite o código.',
}

const ESPERA_PARA_REPETIR_MS = 3000

const auth = useAuthStore()
const id = useId()
const aberto = ref(false)
const conexaoSegura = ref(true)
const cameraPedida = ref(false)
const cameraLigada = ref(false)
const pausada = ref(false)
const processando = ref(false)
const codigo = ref('')
const aviso = ref('')
const erroDaCamera = ref('')
let ultimaRecusa = { texto: '', ate: 0 }

const podeLer = computed(() => auth.pode('etiquetas.ler'))
const mostrarCamera = computed(() => conexaoSegura.value && cameraPedida.value && !erroDaCamera.value)

async function permissaoJaDada() {
  try {
    return (await navigator.permissions?.query({ name: 'camera' }))?.state === 'granted'
  } catch {
    return false
  }
}

async function abrir() {
  conexaoSegura.value = window.isSecureContext
  cameraPedida.value = conexaoSegura.value && (await permissaoJaDada())
  cameraLigada.value = false
  pausada.value = false
  processando.value = false
  codigo.value = ''
  aviso.value = ''
  erroDaCamera.value = ''
  ultimaRecusa = { texto: '', ate: 0 }
  aberto.value = true
}

function fechar() {
  aberto.value = false
  cameraPedida.value = false
  cameraLigada.value = false
}

function focarCodigo() {
  nextTick(() => document.getElementById(`${id}-codigo`)?.focus())
}

function conferirAntes(conteudo, origem) {
  if (!conteudo && origem === 'digitado') return 'Digite o código impresso embaixo do QR Code.'

  const etiqueta = conteudo.length <= TAMANHO_MAXIMO ? interpretar(conteudo) : null
  if (!etiqueta) {
    return origem === 'digitado'
      ? 'Código não reconhecido. Confira o código impresso embaixo do QR Code.'
      : 'Este QR Code não é uma etiqueta do sistema.'
  }
  if (etiqueta.empresa_id !== null && etiqueta.empresa_id !== auth.empresa?.id) {
    return 'Etiqueta não encontrada nesta empresa.'
  }
  if (NOME_DA_DATA[props.uso] && !props.data) {
    return `Preencha ${NOME_DA_DATA[props.uso]} antes de ler a etiqueta.`
  }
  return ''
}

function parametros(conteudo) {
  return {
    conteudo,
    uso: props.uso,
    ...(NOME_DA_DATA[props.uso] ? { data: props.data } : {}),
    ...(props.uso === 'lote' && props.loteId ? { lote_id: props.loteId } : {}),
    ...(props.uso === 'expedicao' && props.expedicaoId ? { expedicao_id: props.expedicaoId } : {}),
  }
}

function mensagemDeJaIncluido({ registro }) {
  return props.uso === 'lote'
    ? `O recebimento ${registro.codigo} já está neste lote.`
    : `O lote ${registro.codigo_lote} já está nesta expedição.`
}

async function recusar(mensagem, conteudo, origem) {
  aviso.value = mensagem
  if (origem === 'camera') {
    ultimaRecusa = { texto: conteudo, ate: Date.now() + ESPERA_PARA_REPETIR_MS }
    pausada.value = true
    await nextTick()
    pausada.value = false
  } else {
    focarCodigo()
  }
}

async function concluir(resposta) {
  fechar()
  await nextTick()
  emit('lido', resposta)
}

async function processar(texto, origem) {
  const conteudo = String(texto ?? '').trim()
  if (processando.value) return
  if (origem === 'camera' && conteudo === ultimaRecusa.texto && Date.now() < ultimaRecusa.ate) return

  aviso.value = ''
  const recusa = conferirAntes(conteudo, origem)
  if (recusa) {
    await recusar(recusa, conteudo, origem)
    return
  }

  processando.value = true
  pausada.value = true
  try {
    const resposta = await etiquetasApi.ler(parametros(conteudo))
    if (props.incluidos.map(String).includes(String(resposta.registro.id))) {
      await recusar(mensagemDeJaIncluido(resposta), conteudo, origem)
      return
    }
    await concluir(resposta)
  } catch (erro) {
    await recusar(mensagemDeErro(erro, 'Não foi possível ler a etiqueta agora.'), conteudo, origem)
  } finally {
    processando.value = false
  }
}

function aoErroDaCamera(erro) {
  erroDaCamera.value = ERROS_DA_CAMERA[erro?.name] ?? 'Não foi possível usar a câmera. Digite o código.'
  cameraPedida.value = false
  focarCodigo()
}
</script>

<template>
  <button v-if="podeLer" class="botao botao--secundario ler-etiqueta" type="button" @click="abrir">
    <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false">
      <path d="M3 3h5v5H3zM12 3h5v5h-5zM3 12h5v5H3z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
      <path d="M12 12h2v2h-2zM15 15h2v2h-2zM15 12h2M12 16v1" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
    </svg>
    Ler etiqueta
  </button>

  <ModalDialogo :aberto="aberto" titulo="Ler etiqueta" largura-maxima="520px" @fechar="fechar">
    <div class="pilha pilha--sm">
      <template v-if="conexaoSegura">
        <div v-if="mostrarCamera" class="camera">
          <CameraDeLeitura :pausada="pausada" @lido="processar($event, 'camera')" @erro="aoErroDaCamera" @ligada="cameraLigada = true" />
          <span class="camera__mira" aria-hidden="true" />
        </div>
        <p v-if="mostrarCamera" class="texto-secundario" role="status">
          {{
            processando
              ? 'Conferindo a etiqueta…'
              : cameraLigada
                ? 'Aponte a câmera para o QR Code da etiqueta.'
                : 'Ligando a câmera…'
          }}
        </p>
        <p v-else-if="erroDaCamera" class="alerta alerta--erro" role="alert">{{ erroDaCamera }}</p>
        <div v-else class="pilha pilha--sm">
          <p class="texto-secundario">
            Ao ligar a câmera, o navegador pede permissão. Toque em Permitir: no Chrome, quem nega não é perguntado
            de novo, e aí é preciso liberar a câmera nas configurações do site.
          </p>
          <button class="botao botao--primario" type="button" @click="cameraPedida = true">Ligar a câmera</button>
        </div>
      </template>
      <p v-else class="alerta alerta--info">
        A câmera só funciona com conexão segura (HTTPS). Digite o código impresso embaixo do QR Code.
      </p>

      <p v-if="aviso" class="alerta alerta--erro" role="alert">{{ aviso }}</p>

      <form class="digitar" novalidate @submit.prevent="processar(codigo, 'digitado')">
        <div class="campo">
          <label class="campo__rotulo" :for="`${id}-codigo`">Ou digite o código</label>
          <div class="digitar__linha">
            <input
              :id="`${id}-codigo`"
              v-model="codigo"
              class="campo__entrada"
              type="text"
              autocomplete="off"
              autocapitalize="characters"
              spellcheck="false"
              :maxlength="TAMANHO_MAXIMO"
              :aria-describedby="`${id}-ajuda`"
            />
            <button class="botao botao--secundario" type="submit" :disabled="processando">Buscar</button>
          </div>
          <span :id="`${id}-ajuda`" class="campo__ajuda">
            Está embaixo do QR Code, por exemplo <span class="sem-quebra">ENT-20260912-003</span>.
          </span>
        </div>
      </form>
    </div>
  </ModalDialogo>
</template>

<style scoped>
.ler-etiqueta {
  display: inline-flex;
  align-items: center;
  gap: var(--espaco-2);
}

.camera {
  position: relative;
  overflow: hidden;
  width: 100%;
  aspect-ratio: 4 / 3;
  max-height: 55vh;
  border-radius: var(--raio-sm);
  background: var(--cinza-900);
}

.camera__mira {
  position: absolute;
  inset: 50% auto auto 50%;
  width: min(60%, 14rem);
  aspect-ratio: 1;
  border: 3px solid var(--branco);
  border-radius: var(--raio-sm);
  box-shadow: 0 0 0 999px rgb(0 0 0 / 0.25);
  transform: translate(-50%, -50%);
  pointer-events: none;
}

.digitar__linha {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: var(--espaco-2);
}

.digitar__linha .campo__entrada {
  min-height: var(--alvo);
  text-transform: uppercase;
}

.sem-quebra {
  white-space: nowrap;
}
</style>
