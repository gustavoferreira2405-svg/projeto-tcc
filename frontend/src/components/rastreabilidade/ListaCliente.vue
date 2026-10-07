<script setup>
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

defineProps({
  percurso: { type: Object, required: true },
})

const emit = defineEmits(['ver-lote'])
</script>

<template>
  <div class="pilha pilha--md">
    <div class="cliente">
      <span class="cliente__etiqueta">Cliente</span>
      <strong class="cliente__nome">{{ percurso.cliente.nome }}</strong>
      <p class="texto-secundario">
        <span v-if="percurso.cliente.documento" class="numero">{{ percurso.cliente.documento }}</span>
        <template v-if="percurso.cliente.localidade"> · {{ percurso.cliente.localidade }}</template>
        <template v-if="percurso.cliente.contato"> · {{ percurso.cliente.contato }}</template>
      </p>
    </div>

    <dl class="resumo">
      <div>
        <dt>Expedições</dt>
        <dd class="numero">{{ percurso.resumo.expedicoes }}</dd>
      </div>
      <div>
        <dt>Lotes recebidos</dt>
        <dd class="numero">{{ percurso.resumo.lotes_recebidos }}</dd>
      </div>
      <div>
        <dt>Primeira entrega</dt>
        <dd class="numero">{{ formatarData(percurso.resumo.primeira_entrega) }}</dd>
      </div>
      <div>
        <dt>Última entrega</dt>
        <dd class="numero">{{ formatarData(percurso.resumo.ultima_entrega) }}</dd>
      </div>
    </dl>

    <p v-if="!percurso.entregas.length" class="estado">Este cliente ainda não recebeu nenhum lote.</p>

    <div v-else class="tabela-area">
      <table class="tabela">
        <thead>
          <tr>
            <th scope="col">Data</th>
            <th scope="col">Nota fiscal</th>
            <th scope="col">Lote</th>
            <th scope="col">Produto</th>
            <th scope="col">Validade</th>
            <th scope="col" class="direita">Quantidade</th>
            <th scope="col"><span class="apenas-leitor">Ações</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="entrega in percurso.entregas" :key="`${entrega.expedicao_id}-${entrega.lote.id}`">
            <td data-rotulo="Data" class="numero">{{ formatarData(entrega.data_expedicao) }}</td>
            <td data-rotulo="Nota fiscal">
              <RouterLink class="numero" :to="{ name: 'expedicoes.detalhe', params: { id: entrega.expedicao_id } }">
                {{ entrega.documento_fiscal || `Expedição ${entrega.expedicao_id}` }}
              </RouterLink>
            </td>
            <td data-rotulo="Lote"><EtiquetaLote :codigo="entrega.lote.codigo_lote" :lote-id="entrega.lote.id" /></td>
            <td data-rotulo="Produto">{{ entrega.lote.produto }}</td>
            <td data-rotulo="Validade" class="numero">{{ formatarData(entrega.lote.data_validade) }}</td>
            <td data-rotulo="Quantidade" class="direita numero">
              {{ formatarQuantidade(entrega.quantidade, entrega.lote.unidade_medida) }}
            </td>
            <td class="acoes">
              <button class="botao-link" type="button" @click="emit('ver-lote', entrega.lote.codigo_lote)">
                Rastrear lote
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<style scoped>
.cliente {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  padding: 1rem 1.25rem;
  border-radius: var(--raio);
  background: var(--azul-100);
  border: 1px solid #c7d7fe;
}

.cliente__etiqueta {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--azul-600);
}

.cliente__nome {
  font-size: var(--tipo-secao);
  color: var(--cinza-900);
}

.resumo {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 1rem;
  margin: 0;
}

.resumo div {
  padding: 0.8rem 1rem;
  border: 1px solid var(--borda);
  border-radius: var(--raio);
  background: var(--cinza-50);
}

.resumo dt {
  font-size: var(--tipo-meta);
  font-weight: 600;
  color: var(--cinza-500);
}

.resumo dd {
  margin: 0.15rem 0 0;
  font-size: var(--tipo-secao);
  font-weight: 700;
  color: var(--verde-900);
}

.estado {
  padding: 2rem 1rem;
  text-align: center;
  color: var(--cinza-500);
}

.tabela-area {
  overflow-x: auto;
}

.tabela {
  width: 100%;
  border-collapse: collapse;
  font-size: var(--tipo-compacto);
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
  padding: 0.8rem 0.85rem;
  border-bottom: 1px solid var(--cinza-100);
}

.direita {
  text-align: right;
}

.acoes {
  text-align: right;
  white-space: nowrap;
}

@media (max-width: 760px) {
  .resumo {
    grid-template-columns: repeat(2, minmax(0, 1fr));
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
    margin-bottom: 0.75rem;
    padding: 0.35rem 0.25rem;
    border: 1px solid var(--borda);
    border-radius: var(--raio);
  }

  .tabela td {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    border-bottom: none;
    text-align: right;
    padding: 0.45rem 0.75rem;
  }

  .tabela td[data-rotulo]::before {
    content: attr(data-rotulo);
    font-size: var(--tipo-meta);
    font-weight: 600;
    color: var(--cinza-500);
    text-align: left;
  }
}
</style>
