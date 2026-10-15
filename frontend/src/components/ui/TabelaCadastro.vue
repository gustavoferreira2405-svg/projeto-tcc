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
})
</script>
<template>
  <div class="tabela-area">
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
      :class="{ 'tabela--atualizando': carregando }"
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
          <th v-if="temAcoes" scope="col" class="tabela__celula--direita">
            <span class="apenas-leitor">Ações</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="linha in linhas" :key="linha.id">
          <td
            v-for="coluna in colunas"
            :key="coluna.chave"
            :data-rotulo="coluna.rotulo"
            :class="`tabela__celula--${coluna.alinhamento || 'esquerda'}`"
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
.tabela-area {
  overflow-x: auto;
}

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

.tabela {
  width: 100%;
  border-collapse: collapse;
  font-size: var(--tipo-compacto);
  font-stretch: var(--largura-tabela);
}

.tabela th {
  padding: var(--espaco-2) var(--espaco-3);
  text-align: left;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--borda);
  white-space: nowrap;
}

.tabela td {
  height: 46px;
  padding: var(--espaco-2) var(--espaco-3);
  border-bottom: 1px solid var(--cinza-100);
  vertical-align: middle;
}

.tabela th:first-child,
.tabela td:first-child {
  padding-left: 0;
}

.tabela th:last-child,
.tabela td:last-child {
  padding-right: 0;
}

.tabela tbody tr:last-child td {
  border-bottom: none;
}

.tabela tbody tr:hover {
  background: var(--cinza-50);
}

.tabela .tabela__celula--direita {
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.tabela .tabela__celula--centro {
  text-align: center;
}

.tabela__acoes {
  text-align: right;
  white-space: nowrap;
}

@media (max-width: 720px) {
  .tabela-area {
    overflow-x: visible;
  }

  .tabela,
  .tabela tbody {
    display: block;
    width: 100%;
  }

  .tabela thead {
    display: none;
  }

  .tabela tr {
    display: grid;
    grid-template-columns: repeat(var(--colunas-celular, 2), minmax(0, 1fr));
    gap: var(--espaco-2) var(--espaco-3);
    padding: var(--espaco-3) 0;
    border-bottom: 1px solid var(--borda);
  }

  .tabela tbody tr:hover {
    background: none;
  }

  .tabela td,
  .tabela th:first-child,
  .tabela td:first-child,
  .tabela td:last-child {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 2px;
    height: auto;
    min-width: 0;
    padding: 0;
    border-bottom: none;
    text-align: left;
  }

  .tabela td::before {
    content: attr(data-rotulo);
    font-size: var(--tipo-meta);
    font-weight: 600;
    color: var(--cinza-500);
  }

  .tabela td:first-child {
    grid-column: 1 / -1;
    font-size: var(--tipo-corpo);
    font-weight: 650;
  }

  .tabela td:first-child::before {
    content: none;
  }

  .tabela .tabela__celula--direita {
    text-align: left;
  }

  .tabela td.tabela__acoes {
    grid-column: 1 / -1;
    flex-direction: row;
    flex-wrap: wrap;
    gap: var(--espaco-2);
  }

  .tabela td.tabela__acoes::before {
    content: none;
  }

  .tabela td.tabela__acoes:empty {
    display: none;
  }
}
</style>
