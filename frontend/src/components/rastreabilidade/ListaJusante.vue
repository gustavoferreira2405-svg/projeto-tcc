<script setup>
import EtiquetaLote from '@/components/ui/EtiquetaLote.vue'
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

defineProps({
  percurso: { type: Object, required: true },
})
</script>
<template>
  <div class="ficha">
    <div class="ficha__lote">
      <EtiquetaLote :codigo="percurso.lote_mp" origem grande />
      <p class="ficha__produto">{{ percurso.materia_prima.nome }}</p>
      <p v-if="percurso.fornecedores.length" class="texto-secundario">
        Fornecedor:
        <template v-for="(f, i) in percurso.fornecedores" :key="f.id">
          {{ i > 0 ? ' · ' : '' }}{{ f.nome }}<span v-if="f.contato"> ({{ f.contato }})</span>
        </template>
      </p>
      <p v-if="percurso.procedencias.length" class="texto-secundario">
        Procedência: {{ percurso.procedencias.join(' · ') }}
      </p>
      <p class="texto-secundario">
        <template v-if="percurso.data_recebimento">
          Recebido em <span class="numero">{{ formatarData(percurso.data_recebimento) }}</span> ·
        </template>
        Nota de compra:
        <span v-if="percurso.documento_fiscal" class="numero">{{ percurso.documento_fiscal }}</span>
        <template v-else>não informada</template>
      </p>
    </div>

    <div class="regua">
      <dl class="regua__linha">
        <div class="regua__item">
          <dt>Lotes atingidos</dt>
          <dd class="regua__valor numero">{{ percurso.resumo.lotes_afetados }}</dd>
        </div>
        <div class="regua__item">
          <dt>Matéria-prima consumida</dt>
          <dd class="regua__valor numero">
            {{ formatarQuantidade(percurso.resumo.quantidade_total_consumida, percurso.materia_prima.unidade_medida) }}
          </dd>
        </div>
        <div class="regua__item">
          <dt>Produto acabado envolvido</dt>
          <dd class="regua__valor numero">{{ formatarQuantidade(percurso.resumo.volume_total_produzido) }}</dd>
        </div>
        <div class="regua__item">
          <dt>Clientes a avisar</dt>
          <dd class="regua__valor regua__valor--atencao numero">{{ percurso.resumo.clientes_atingidos ?? 0 }}</dd>
        </div>
      </dl>
    </div>

    <ol class="cadeia">
      <li class="marco" aria-labelledby="marco-lotes">
        <h3 id="marco-lotes" class="marco__titulo">
          Lotes de produção <span class="marco__apoio">onde esta matéria-prima foi usada</span>
        </h3>
        <p v-if="!percurso.lotes.length" class="vazio">
          Nenhum lote de produção usou esta matéria-prima com este lote de origem.
        </p>
        <div v-else class="tabela-area">
          <table class="tabela">
            <thead>
              <tr>
                <th scope="col">Lote de produção</th>
                <th scope="col">Produto</th>
                <th scope="col">Fabricação</th>
                <th scope="col">Validade</th>
                <th scope="col" class="direita">Consumiu</th>
                <th scope="col" class="direita">Produziu</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="lote in percurso.lotes" :key="lote.id">
                <td data-rotulo="Lote de produção">
                  <span class="lote">
                    <EtiquetaLote :codigo="lote.codigo_lote" :lote-id="lote.id" />
                    <span v-if="lote.principal" class="marca-principal">como principal</span>
                  </span>
                </td>
                <td data-rotulo="Produto">{{ lote.produto.nome }}</td>
                <td data-rotulo="Fabricação" class="numero">{{ formatarData(lote.data_fabricacao) }}</td>
                <td data-rotulo="Validade" class="numero">{{ formatarData(lote.data_validade) }}</td>
                <td data-rotulo="Consumiu" class="direita numero">
                  {{ formatarQuantidade(lote.quantidade_utilizada, percurso.materia_prima.unidade_medida) }}
                </td>
                <td data-rotulo="Produziu" class="direita numero">
                  {{ formatarQuantidade(lote.quantidade_produzida, lote.unidade_medida) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </li>

      <li class="marco" aria-labelledby="marco-clientes">
        <h3 id="marco-clientes" class="marco__titulo">
          Clientes a avisar <span class="marco__apoio">quem recebeu esses lotes</span>
        </h3>
        <p v-if="!percurso.clientes?.length" class="vazio">
          Nenhum destes lotes saiu para clientes. O recall fica restrito ao estoque da agroindústria.
        </p>
        <ul v-else class="linhas">
          <li v-for="linha in percurso.clientes" :key="linha.cliente.id" class="linha">
            <div class="linha__principal">
              <strong>{{ linha.cliente.nome }}</strong>
              <span v-if="linha.cliente.localidade" class="texto-secundario">{{ linha.cliente.localidade }}</span>
            </div>
            <p class="contato">
              {{ linha.cliente.contato || 'Sem contato cadastrado' }}
              <span v-if="linha.cliente.documento" class="texto-secundario numero"> · {{ linha.cliente.documento }}</span>
            </p>
            <p class="recebidos">
              Recebeu
              <span v-for="codigo in linha.lotes" :key="codigo" class="recebidos__lote">
                <EtiquetaLote :codigo="codigo" />
              </span>
              <span class="texto-secundario">
                em {{ linha.entregas }} {{ linha.entregas === 1 ? 'entrega' : 'entregas' }}, a última em
                <span class="numero">{{ formatarData(linha.ultima_entrega) }}</span>.
              </span>
            </p>
          </li>
        </ul>
      </li>
    </ol>
  </div>
</template>
<style scoped>
.regua__valor--atencao {
  color: var(--atencao-texto);
}

.lote {
  display: inline-flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--espaco-2);
}

.contato {
  font-weight: 600;
}

.recebidos {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: var(--espaco-1) var(--espaco-2);
  font-size: var(--tipo-compacto);
}

.vazio {
  padding: var(--espaco-4);
  border: 1px dashed var(--cinza-300);
  border-radius: var(--raio-sm);
  color: var(--cinza-700);
}

.tabela-area {
  overflow-x: auto;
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
  padding: var(--espaco-3);
  border-bottom: 1px solid var(--cinza-100);
}

.direita {
  text-align: right;
}

@media (max-width: 760px) {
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
    margin-bottom: var(--espaco-3);
    padding: var(--espaco-1) 0;
    border: 1px solid var(--borda);
    border-radius: var(--raio-sm);
    background: var(--branco);
  }

  .tabela td {
    display: flex;
    justify-content: space-between;
    gap: var(--espaco-4);
    padding: var(--espaco-2) var(--espaco-3);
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
}
</style>
