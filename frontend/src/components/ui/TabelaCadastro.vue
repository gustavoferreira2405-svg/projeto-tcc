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
    <table v-else class="tabela" :class="{ 'tabela--atualizando': carregando }" :aria-busy="carregando">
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
  padding: 0.5rem 0.85rem 0.7rem;
  text-align: left;
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--borda);
  white-space: nowrap;
}

.tabela td {
  padding: var(--espaco-3) var(--espaco-3);
  border-bottom: 1px solid var(--cinza-100);
  vertical-align: middle;
}

.tabela tbody tr:last-child td {
  border-bottom: none;
}

.tabela tbody tr:hover {
  background: var(--cinza-50);
}

.tabela__celula--direita {
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.tabela__celula--centro {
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
  .tabela tbody,
  .tabela tr,
  .tabela td {
    display: block;
    width: 100%;
  }

  .tabela thead {
    display: none;
  }

  .tabela tr {
    border: 1px solid var(--cinza-300);
    border-radius: var(--raio);
    margin-bottom: 0.75rem;
    padding: 0.35rem 0.25rem;
    background: var(--branco);
  }

  .tabela td {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
    padding: 0.5rem 0.75rem;
    border-bottom: none;
    text-align: right;
  }

  .tabela td::before {
    content: attr(data-rotulo);
    font-size: var(--tipo-meta);
    font-weight: 600;
    color: var(--cinza-500);
    text-align: left;
  }

  .tabela__acoes {
    justify-content: flex-end;
    border-top: 1px solid var(--cinza-100);
    margin-top: 0.25rem;
    padding-top: 0.6rem;
  }

  .tabela__acoes::before {
    content: none;
  }
}
</style>
