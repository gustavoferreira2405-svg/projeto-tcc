<script setup>
defineProps({
  // Cada coluna: { chave, rotulo, alinhamento? }
  colunas: { type: Array, required: true },
  linhas: { type: Array, default: () => [] },
  carregando: { type: Boolean, default: false },
  erro: { type: String, default: '' },
  mensagemVazia: { type: String, default: 'Nenhum registro encontrado.' },
  temAcoes: { type: Boolean, default: false },
})
</script>

<template>
  <div class="tabela-area">
    <p v-if="erro" class="alerta alerta--erro" role="alert">{{ erro }}</p>

    <p v-else-if="carregando" class="estado" role="status">Carregando…</p>

    <p v-else-if="!linhas.length" class="estado">{{ mensagemVazia }}</p>

    <table v-else class="tabela">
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
  </div>
</template>

<style scoped>
.tabela-area {
  overflow-x: auto;
}

.estado {
  padding: 2rem 1rem;
  text-align: center;
  color: var(--cinza-500);
}

.tabela {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.9375rem;
}

.tabela th {
  padding: 0.6rem 0.75rem;
  text-align: left;
  font-size: 0.8125rem;
  font-weight: 700;
  letter-spacing: 0.03em;
  text-transform: uppercase;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--cinza-300);
  white-space: nowrap;
}

.tabela td {
  padding: 0.75rem;
  border-bottom: 1px solid var(--cinza-100);
  vertical-align: middle;
}

.tabela tbody tr:hover {
  background: var(--cinza-50);
}

.tabela__celula--direita {
  text-align: right;
}

.tabela__celula--centro {
  text-align: center;
}

.tabela__acoes {
  text-align: right;
  white-space: nowrap;
}

/*
  No celular a tabela vira uma pilha de cartões: cada célula ganha o próprio
  rótulo à esquerda. Rolagem horizontal em tabela é o erro clássico de
  responsividade, e aqui o uso em campo é justamente pelo telefone.
*/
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
    font-size: 0.8125rem;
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
