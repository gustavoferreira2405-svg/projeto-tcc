<script setup>
import EstadoCarregando from '@/components/ui/EstadoCarregando.vue'

defineProps({
  colunas: { type: Array, required: true },
  linhas: { type: Array, default: () => [] },
  carregando: { type: Boolean, default: false },
  erro: { type: String, default: '' },
  mensagemVazia: { type: String, default: 'Nenhum registro encontrado.' },
  temAcoes: { type: Boolean, default: false },
  recarregar: { type: Function, default: null },
  colunasCelular: { type: Number, default: 2 },
  destaque: { type: String, default: '' },
  cabecalhoFixo: { type: Boolean, default: false },
})
</script>
<template>
  <div class="tabela-area" :class="{ 'tabela-area--cabecalho-fixo': cabecalhoFixo }">
    <div v-if="erro" class="alerta alerta--erro falha" role="alert">
      <p>{{ erro }}</p>
      <button v-if="recarregar" class="botao botao--secundario" type="button" @click="recarregar()">
        Tentar de novo
      </button>
    </div>
    <EstadoCarregando v-else-if="carregando && !linhas.length" rotulo="Carregando a lista…" />
    <div v-else-if="!linhas.length" class="estado">
      <p>{{ mensagemVazia }}</p>
      <div v-if="$slots.vazio" class="estado__acoes">
        <slot name="vazio" />
      </div>
    </div>
    <table
      v-else
      class="tabela"
      :class="{ 'tabela--atualizando': carregando, 'tabela--com-acoes': temAcoes }"
      :style="{ '--colunas-celular': colunasCelular }"
      :aria-busy="carregando"
    >
      <thead>
        <tr>
          <th
            v-for="coluna in colunas"
            :key="coluna.chave"
            scope="col"
            :class="`tabela__celula--${coluna.alinhamento || 'esquerda'}`"
          >
            {{ coluna.rotulo }}
          </th>
          <th v-if="temAcoes" scope="col" class="tabela__acoes">Ações</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="linha in linhas" :key="linha.id">
          <td
            v-for="coluna in colunas"
            :key="coluna.chave"
            :data-rotulo="coluna.rotulo"
            :class="[
              `tabela__celula--${coluna.alinhamento || 'esquerda'}`,
              { tabela__destaque: coluna.chave === destaque },
            ]"
          >
            <slot :name="`celula-${coluna.chave}`" :linha="linha">
              {{ linha[coluna.chave] }}
            </slot>
          </td>
          <td v-if="temAcoes" class="tabela__acoes">
            <slot name="acoes" :linha="linha" />
          </td>
        </tr>
      </tbody>
    </table>
    <p v-if="carregando && linhas.length" class="apenas-leitor" role="status">Atualizando a lista…</p>
  </div>
</template>
<style scoped>
.estado {
  display: grid;
  justify-items: center;
  gap: var(--espaco-3);
  padding: var(--espaco-6) var(--espaco-4);
  text-align: center;
  color: var(--cinza-700);
}

.estado__acoes {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: var(--espaco-2);
}

.tabela--atualizando {
  opacity: 0.55;
  transition: opacity 0.15s ease-out;
}
</style>
