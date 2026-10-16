<script setup>
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

defineProps({
  percurso: { type: Object, required: true },
})

const emit = defineEmits(['ver-lote'])
</script>

<template>
  <div class="ficha">
    <div class="ficha__lote">
      <span class="texto-secundario">Cliente</span>
      <strong class="cliente__nome">{{ percurso.cliente.nome }}</strong>
      <p class="texto-secundario">
        <span v-if="percurso.cliente.documento" class="numero">{{ percurso.cliente.documento }}</span>
        <template v-if="percurso.cliente.localidade">, {{ percurso.cliente.localidade }}</template>
        <template v-if="percurso.cliente.contato">, {{ percurso.cliente.contato }}</template>
      </p>
    </div>

    <div class="regua regua--compacta">
      <dl class="regua__linha">
        <div class="regua__item">
          <dt>Expedições</dt>
          <dd class="regua__valor numero">{{ percurso.resumo.expedicoes }}</dd>
        </div>
        <div class="regua__item">
          <dt>Lotes recebidos</dt>
          <dd class="regua__valor numero">{{ percurso.resumo.lotes_recebidos }}</dd>
        </div>
        <div class="regua__item">
          <dt>Primeira entrega</dt>
          <dd class="regua__valor numero">{{ formatarData(percurso.resumo.primeira_entrega) }}</dd>
        </div>
        <div class="regua__item">
          <dt>Última entrega</dt>
          <dd class="regua__valor numero">{{ formatarData(percurso.resumo.ultima_entrega) }}</dd>
        </div>
      </dl>
    </div>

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
            <td class="tabela__acoes">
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
.cliente__nome {
  font-size: var(--tipo-secao);
  color: var(--cinza-900);
}

.estado {
  padding: 2rem 1rem;
  text-align: center;
  color: var(--cinza-500);
}
</style>
