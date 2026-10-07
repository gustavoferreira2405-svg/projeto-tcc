<script setup>
import { ref } from 'vue'

import { rastreabilidadeApi } from '@/api/rastreabilidade'
import { mensagemDeErroEmArquivo, salvarArquivo } from '@/composables/useDownload'

const props = defineProps({
  codigoLote: { type: String, required: true },
  secundario: { type: Boolean, default: false },
})

const gerando = ref(false)
const erro = ref('')

async function baixar() {
  gerando.value = true
  erro.value = ''
  try {
    const arquivo = await rastreabilidadeApi.pdfDoLote(props.codigoLote)
    salvarArquivo(arquivo, `rastreabilidade-${props.codigoLote}.pdf`)
  } catch (e) {
    erro.value = await mensagemDeErroEmArquivo(e, 'Não foi possível gerar o documento agora.')
  } finally {
    gerando.value = false
  }
}
</script>

<template>
  <span class="pdf">
    <button
      class="botao"
      :class="secundario ? 'botao--secundario' : 'botao--primario'"
      type="button"
      :disabled="gerando"
      :aria-busy="gerando"
      @click="baixar"
    >
      {{ gerando ? 'Gerando o documento…' : 'Baixar relatório em PDF' }}
    </button>
    <span v-if="erro" class="pdf__erro" role="alert">{{ erro }}</span>
  </span>
</template>

<style scoped>
.pdf {
  display: inline-flex;
  flex-direction: column;
  gap: 0.35rem;
}

.pdf__erro {
  font-size: var(--tipo-meta);
  color: var(--vermelho-600);
}
</style>
