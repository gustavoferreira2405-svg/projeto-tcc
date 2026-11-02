<script setup>
import { QrcodeStream, setZXingModuleOverrides } from 'vue-qrcode-reader'
import leitorEmWasm from 'zxing-wasm/reader/zxing_reader.wasm?url'

setZXingModuleOverrides({
  locateFile: (arquivo, prefixo) => (arquivo.endsWith('.wasm') ? leitorEmWasm : prefixo + arquivo),
})

defineProps({
  pausada: { type: Boolean, default: false },
})

const emit = defineEmits(['lido', 'erro', 'ligada'])

const formatos = ['qr_code']
const camera = { facingMode: 'environment' }

function aoDetectar(codigos) {
  const texto = codigos?.[0]?.rawValue
  if (texto) emit('lido', texto)
}
</script>

<template>
  <QrcodeStream
    :paused="pausada"
    :formats="formatos"
    :constraints="camera"
    @detect="aoDetectar"
    @error="emit('erro', $event)"
    @camera-on="emit('ligada')"
  />
</template>
