<script setup>
import { formatarData, formatarQuantidade } from '@/composables/useFormatacao'

defineProps({
  percurso: { type: Object, required: true },
})
</script>
<template>
  <div class="pilha pilha--md">
    <div class="origem">
      <span class="origem__etiqueta">Lote de matéria-prima</span>
      <div class="origem__conteudo">
        <strong class="origem__codigo numero">{{ percurso.lote_mp }}</strong>
        <p>{{ percurso.materia_prima.nome }}</p>
        <p v-if="percurso.fornecedores.length" class="texto-secundario">
          Fornecedor:
          <template v-for="(f, i) in percurso.fornecedores" :key="f.id">
            {{ i > 0 ? ' · ' : '' }}{{ f.nome }}<span v-if="f.contato"> ({{ f.contato }})</span>
          </template>
        </p>
        <p v-if="percurso.procedencias.length" class="texto-secundario">
          Procedência: {{ percurso.procedencias.join(' · ') }}
        </p>
      </div>
    </div>
    <div class="alcance">
      <div class="alcance__metrica">
        <span class="alcance__rotulo">Lotes atingidos</span>
        <strong class="numero">{{ percurso.resumo.lotes_afetados }}</strong>
      </div>
      <div class="alcance__metrica">
        <span class="alcance__rotulo">Matéria-prima consumida</span>
        <strong class="numero">
          {{ formatarQuantidade(percurso.resumo.quantidade_total_consumida, percurso.materia_prima.unidade_medida) }}
        </strong>
      </div>
      <div class="alcance__metrica">
        <span class="alcance__rotulo">Produto acabado envolvido</span>
        <strong class="numero">
          {{ formatarQuantidade(percurso.resumo.volume_total_produzido) }}
        </strong>
      </div>
      <div class="alcance__metrica alcance__metrica--clientes">
        <span class="alcance__rotulo">Clientes a avisar</span>
        <strong class="numero">{{ percurso.resumo.clientes_atingidos ?? 0 }}</strong>
      </div>
    </div>
    <p v-if="!percurso.lotes.length" class="estado">
      Nenhum lote de produção usou esta matéria-prima com este lote de origem.
    </p>
    <template v-else>
      <p class="seta" aria-hidden="true">↓ foi para</p>
      <div class="tabela-area">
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
                <RouterLink
                  class="codigo"
                  :to="{ name: 'lotes.detalhe', params: { id: lote.id } }"
                >
                  {{ lote.codigo_lote }}
                </RouterLink>
                <span v-if="lote.principal" class="etiqueta">como principal</span>
              </td>
              <td data-rotulo="Produto">{{ lote.produto.nome }}</td>
              <td data-rotulo="Fabricação">{{ formatarData(lote.data_fabricacao) }}</td>
              <td data-rotulo="Validade">{{ formatarData(lote.data_validade) }}</td>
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

      <p class="seta" aria-hidden="true">↓ chegou a</p>

      <p v-if="!percurso.clientes?.length" class="estado">
        Nenhum destes lotes saiu para clientes. O recall fica restrito ao estoque da agroindústria.
      </p>

      <ul v-else class="clientes">
        <li v-for="linha in percurso.clientes" :key="linha.cliente.id" class="cliente">
          <div class="cliente__topo">
            <strong>{{ linha.cliente.nome }}</strong>
            <span v-if="linha.cliente.localidade" class="texto-secundario">{{ linha.cliente.localidade }}</span>
          </div>
          <p class="cliente__contato">
            {{ linha.cliente.contato || 'Sem contato cadastrado' }}
            <span v-if="linha.cliente.documento" class="texto-secundario numero">· {{ linha.cliente.documento }}</span>
          </p>
          <p class="cliente__lotes">
            Recebeu
            <template v-for="(codigo, i) in linha.lotes" :key="codigo"
              >{{ i > 0 ? ', ' : '' }}<span class="numero">{{ codigo }}</span></template
            ><span class="texto-secundario"
              >, em {{ linha.entregas }} {{ linha.entregas === 1 ? 'entrega' : 'entregas' }}, a última em
              {{ formatarData(linha.ultima_entrega) }}.</span
            >
          </p>
        </li>
      </ul>
    </template>
  </div>
</template>
<style scoped>
.origem {
  border: 2px solid var(--laranja-600);
  border-radius: var(--raio);
  background: var(--laranja-100);
  padding: 1rem 1.25rem;
}

.origem__etiqueta {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--laranja-600);
}

.origem__conteudo {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  margin-top: 0.35rem;
}

.origem__codigo {
  font-size: 1.4rem;
  letter-spacing: 0.02em;
  color: #7a3c06;
}

.alcance {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1rem;
}

.alcance__metrica {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  padding: 0.9rem 1rem;
  background: var(--cinza-50);
  border: 1px solid var(--cinza-300);
  border-radius: var(--raio);
}

.alcance__rotulo {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--cinza-500);
}

.alcance__metrica strong {
  font-size: 1.4rem;
  color: var(--verde-900);
}

.alcance__metrica--clientes {
  background: var(--laranja-100);
  border-color: #f5c99a;
}

.alcance__metrica--clientes strong {
  color: #7a3c06;
}

.clientes {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.cliente {
  display: flex;
  flex-direction: column;
  gap: 0.45rem;
  padding: 1rem 1.1rem;
  border: 1px solid var(--borda);
  border-left: 3px solid var(--laranja-600);
  border-radius: var(--raio);
  background: var(--branco);
}

.cliente__topo {
  display: flex;
  flex-direction: column;
}

.cliente__contato {
  font-weight: 600;
}

.cliente__lotes {
  font-size: 0.9375rem;
}

.seta {
  text-align: center;
  font-size: 0.875rem;
  font-weight: 600;
  color: var(--cinza-500);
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
  font-size: 0.9375rem;
}

.tabela th {
  padding: 0.6rem 0.75rem;
  text-align: left;
  font-size: 0.8125rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  color: var(--cinza-500);
  border-bottom: 1px solid var(--cinza-300);
  white-space: nowrap;
}

.tabela td {
  padding: 0.75rem;
  border-bottom: 1px solid var(--cinza-100);
}

.direita {
  text-align: right;
}

.codigo {
  font-family: var(--fonte-num);
  font-weight: 700;
  text-decoration: none;
}

.codigo:hover {
  text-decoration: underline;
}

.etiqueta {
  display: inline-block;
  margin-left: 0.4rem;
  padding: 0.1rem 0.5rem;
  border-radius: 999px;
  font-size: 0.7rem;
  font-weight: 700;
  background: var(--verde-100);
  color: var(--verde-900);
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
    border: 1px solid var(--cinza-300);
    border-radius: var(--raio);
    margin-bottom: 0.75rem;
    padding: 0.35rem 0.25rem;
    background: var(--branco);
  }

  .tabela td {
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    border-bottom: none;
    text-align: right;
    padding: 0.5rem 0.75rem;
  }

  .tabela td::before {
    content: attr(data-rotulo);
    font-size: 0.8125rem;
    font-weight: 600;
    color: var(--cinza-500);
    text-align: left;
  }
}
</style>
