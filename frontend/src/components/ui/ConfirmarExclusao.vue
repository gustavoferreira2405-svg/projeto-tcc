<script setup>
import ModalDialogo from '@/components/ui/ModalDialogo.vue'

defineProps({
  aberto: { type: Boolean, default: false },
  titulo: { type: String, required: true },
  pergunta: { type: String, required: true },
  registro: { type: String, default: '' },
  consequencia: { type: String, default: '' },
  erro: { type: String, default: '' },
  excluindo: { type: Boolean, default: false },
  rotuloConfirmar: { type: String, default: 'Excluir' },
  rotuloEmAndamento: { type: String, default: 'Excluindo…' },
})

const emit = defineEmits(['confirmar', 'cancelar'])
</script>

<template>
  <ModalDialogo :aberto="aberto" :titulo="titulo" largura-maxima="460px" @fechar="emit('cancelar')">
    <div class="pilha pilha--sm">
      <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>
      <p>
        {{ pergunta }}
        <strong v-if="registro" class="numero">{{ registro }}</strong>?
      </p>
      <p v-if="consequencia" class="alerta alerta--info">{{ consequencia }}</p>
      <slot />
    </div>
    <template #acoes>
      <button class="botao botao--secundario" type="button" @click="emit('cancelar')">Cancelar</button>
      <button class="botao botao--perigo" type="button" :disabled="excluindo" @click="emit('confirmar')">
        {{ excluindo ? rotuloEmAndamento : rotuloConfirmar }}
      </button>
    </template>
  </ModalDialogo>
</template>
