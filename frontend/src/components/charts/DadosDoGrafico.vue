<script setup>
import { computed } from 'vue'

const props = defineProps({
  titulo: { type: String, default: '' },
  rotulos: { type: Array, required: true },
  dados: { type: Array, required: true },
  formatador: { type: Function, default: (v) => v },
  rotuloDaColuna: { type: String, default: 'Período' },
  linhaFinal: { type: Object, default: null },
  marcas: { type: Array, default: () => [] },
})

const linhas = computed(() =>
  props.rotulos.map((rotulo, i) => ({
    rotulo,
    marca: props.marcas[i] ?? '',
    valor: props.dados[i] === null || props.dados[i] === undefined ? '—' : props.formatador(props.dados[i]),
  })),
)
</script>

<template>
  <details class="dados-do-grafico">
    <summary>Ver os números do gráfico</summary>
    <div class="dados-do-grafico__area">
      <table>
        <caption class="apenas-leitor">{{ titulo }}</caption>
        <thead>
          <tr>
            <th scope="col">{{ rotuloDaColuna }}</th>
            <th scope="col" class="direita">{{ titulo }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="linha in linhas" :key="linha.rotulo">
            <th scope="row">
              {{ linha.rotulo }}
              <span v-if="linha.marca" class="dados-do-grafico__marca">({{ linha.marca }})</span>
            </th>
            <td class="direita numero">{{ linha.valor }}</td>
          </tr>
        </tbody>
        <tfoot v-if="linhaFinal">
          <tr class="dados-do-grafico__final">
            <th scope="row">{{ linhaFinal.rotulo }}</th>
            <td class="direita numero">{{ linhaFinal.valor }}</td>
          </tr>
        </tfoot>
      </table>
    </div>
  </details>
</template>

<style scoped>
.dados-do-grafico {
  margin-top: 0.75rem;
  font-size: var(--tipo-compacto);
}

.dados-do-grafico summary {
  display: inline-flex;
  align-items: center;
  min-height: 36px;
  padding: 0 0.25rem;
  border-radius: var(--raio-sm);
  font-weight: 600;
  color: var(--verde-700);
  cursor: pointer;
}

.dados-do-grafico summary:hover {
  text-decoration: underline;
}

.dados-do-grafico__area {
  max-height: 320px;
  margin-top: 0.5rem;
  overflow: auto;
  border: 1px solid var(--borda);
  border-radius: var(--raio);
}

table {
  width: 100%;
  border-collapse: collapse;
}

th,
td {
  padding: 0.5rem 0.85rem;
  border-bottom: 1px solid var(--cinza-100);
  text-align: left;
}

thead th {
  position: sticky;
  top: 0;
  background: var(--cinza-50);
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

tbody th {
  font-weight: 400;
}

.dados-do-grafico__marca {
  color: var(--cinza-500);
  font-size: var(--tipo-meta);
}

tfoot th,
tfoot td {
  border-top: 1px dashed var(--borda-campo);
  border-bottom: 0;
  font-weight: 600;
}

.direita {
  text-align: right;
}
</style>
